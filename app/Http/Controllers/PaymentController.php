<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Services\BillPaymentService;
use App\Services\SmsNotificationService;
use App\Traits\LogsActivity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;

class PaymentController extends Controller
{
    use LogsActivity;

    public function index(Request $request): View
    {
        $query = trim((string) $request->input('q', ''));

        $payments = Payment::query()
            ->with([
                'customer:id,account_number,first_name,last_name,title,phone',
                'bill:id,bill_number',
                'receiver:id,name',
                'overpaymentEntries',
                'receiptSms',
            ])
            ->when($query !== '', function ($rows) use ($query) {
                $like = '%'.$query.'%';
                $rows->where(function ($search) use ($like) {
                    $search->where('receipt_number', 'like', $like)
                        ->orWhere('reference', 'like', $like)
                        ->orWhereHas('customer', function ($customer) use ($like) {
                            $customer->where('account_number', 'like', $like)
                                ->orWhere('first_name', 'like', $like)
                                ->orWhere('last_name', 'like', $like);
                        })
                        ->orWhereHas('bill', function ($bill) use ($like) {
                            $bill->where('bill_number', 'like', $like);
                        });
                });
            })
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $this->appendCollectionTotals($payments->getCollection());

        return view('payments.index', compact('payments', 'query'));
    }

    /**
     * Attach customer-facing collection totals for the Payments list (avoids N+1).
     */
    private function appendCollectionTotals($payments): void
    {
        $batchIds = $payments->pluck('collection_batch_id')->filter()->unique()->values();
        $byBatch = collect();
        if ($batchIds->isNotEmpty()) {
            $byBatch = Payment::query()
                ->with('overpaymentEntries')
                ->whereIn('collection_batch_id', $batchIds->all())
                ->get()
                ->groupBy('collection_batch_id');
        }

        foreach ($payments as $payment) {
            $siblings = collect([$payment]);
            if (filled($payment->collection_batch_id) && $byBatch->has($payment->collection_batch_id)) {
                $siblings = $byBatch->get($payment->collection_batch_id);
            } elseif (! $payment->isAutoWalletCredit() && $payment->paid_on && $payment->received_by) {
                $siblings = $payment->collectionPayments();
            }

            $cash = round((float) $siblings
                ->filter(fn (Payment $row) => $row->payment_method !== 'wallet')
                ->sum(fn (Payment $row) => $row->exactPaidAmount()), 2);
            $parts = $siblings->count();

            $payment->setAttribute('collection_cash_received', $cash > 0 ? $cash : $payment->exactPaidAmount());
            $payment->setAttribute('collection_parts', $parts);
            $payment->setAttribute('is_collection_slice', $parts > 1);
        }
    }

    public function edit(Payment $payment): View
    {
        abort_unless($this->canEditPayments(), 403);

        $payment->load(['customer', 'bill', 'receiver']);

        $this->logActivity('payment_edit_viewed', 'Opened payment '.$payment->receipt_number.' for editing', $payment, [
            'receipt_number' => $payment->receipt_number,
            'amount' => (float) $payment->amount,
        ]);

        return view('payments.edit', compact('payment'));
    }

    public function update(Request $request, Payment $payment, BillPaymentService $payments): RedirectResponse
    {
        abort_unless($this->canEditPayments(), 403);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|in:cash,bank_transfer,cheque,card,wallet,mobile_payment',
            'paid_on' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        $validated['paid_on'] = Payment::parsePaidOn($validated['paid_on'])->toDateTimeString();

        try {
            $updated = $payments->updatePayment($payment, $validated, $request->user()?->id);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('payments.edit', $updated)
            ->with('success', 'Payment '.$updated->receipt_number.' updated.');
    }

    public function destroy(Request $request, Payment $payment, BillPaymentService $payments): RedirectResponse
    {
        $receipt = $payment->receipt_number;
        $billId = $payment->bill_id;

        try {
            $payments->deletePayment($payment, $request->user()?->id);
        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $redirect = $request->input('redirect_to') === 'bill' && $billId
            ? redirect()->route('bills.show', $billId)
            : redirect()->route('payments.index');

        return $redirect->with('success', 'Payment '.$receipt.' deleted and the bill balance was restored.');
    }

    public function print(Request $request, Payment $payment): View
    {
        $payment->load(['bill.payments', 'bill.customer', 'customer.division', 'receiver', 'overpaymentEntries', 'receiptSms']);
        $language = 'both';
        $format = $request->input('format') === 'thermal' ? 'thermal' : 'a5';

        try {
            ActivityLog::logPaymentReceiptViewed($payment);
        } catch (\Throwable $exception) {
            // Receipt printing must not fail if logging fails.
        }

        return view('payments.receipt', compact('payment', 'language', 'format'));
    }

    /**
     * Download the bilingual payment receipt as a PDF (A5 landscape): English with Tamil on the same page.
     * Multi-bill Take Payment collections show the full customer paid amount.
     */
    public function pdf(Request $request, Payment $payment): Response
    {
        $payment->load(['bill.payments', 'bill.customer', 'customer.division', 'receiver', 'overpaymentEntries']);

        $fontDir = str_replace('\\', '/', storage_path('fonts'));

        $pdf = Pdf::loadView('payments.receipt', [
            'payment' => $payment,
            'language' => 'both',
            'format' => 'a5',
            'forPdf' => true,
            'public' => true,
            'fontDir' => $fontDir,
        ])->setPaper('a5', 'landscape');

        $options = $pdf->getDomPDF()->getOptions();
        $options->setChroot([base_path(), storage_path(), $fontDir]);
        $options->set('fontDir', $fontDir);
        $options->set('fontCache', $fontDir);
        $options->set('isRemoteEnabled', false);
        $options->set('isFontSubsettingEnabled', true);
        $options->set('defaultFont', 'Noto Sans');
        $options->set('dpi', 96);

        $filename = 'receipt_'.$payment->receipt_number.'_en_ta_'.now()->format('Ymd_His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Send the receipt SMS for a payment after the fact, for example once the customer's mobile
     * number has been added or corrected. The Payments page posts a normal form; the receipt page
     * posts with fetch() so it does not reload (and print) again.
     */
    public function sendSms(Request $request, Payment $payment, SmsNotificationService $sms): RedirectResponse|JsonResponse
    {
        $again = $request->boolean('again');
        $result = $sms->sendPaymentReceipt($payment, $again);

        try {
            $this->logActivity(
                'payment_receipt_sms',
                ($result['success'] ? 'Sent' : 'Could not send').' receipt SMS for '.$payment->receipt_number.($again ? ' (send again)' : '').': '.$result['message'],
                $payment,
                [
                    'receipt_number' => $payment->receipt_number,
                    'success' => (bool) $result['success'],
                    'send_again' => $again,
                    'message' => $result['message'],
                ]
            );
        } catch (\Throwable $exception) {
            report($exception);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => (bool) $result['success'],
                'message' => $result['message'],
                'already_sent' => (bool) ($result['already_sent'] ?? false),
                'no_phone' => (bool) ($result['no_phone'] ?? false),
            ]);
        }

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    private function canEditPayments(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

}

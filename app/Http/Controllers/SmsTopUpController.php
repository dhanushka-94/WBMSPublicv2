<?php

namespace App\Http\Controllers;

use App\Models\SmsWalletEntry;
use App\Services\SmsWalletService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsTopUpController extends Controller
{
    public function index(Request $request, SmsWalletService $wallet): View
    {
        $filters = [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
        ];

        $query = SmsWalletEntry::query()
            ->where('type', SmsWalletEntry::TYPE_TOPUP)
            ->orderByDesc('id');

        if ($filters['date_from']) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if ($filters['date_to']) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $topups = (clone $query)->paginate(50)->withQueryString();

        $totalToppedUp = (float) (clone $query)->sum('amount');
        $topUpCount = (clone $query)->count();

        return view('sms.topups', [
            'topups' => $topups,
            'filters' => $filters,
            'walletBalance' => $wallet->balance(),
            'walletLow' => $wallet->isLow() || $wallet->isEmpty(),
            'totalToppedUp' => $totalToppedUp,
            'topUpCount' => $topUpCount,
            'isSuperAdmin' => auth()->user()?->role === 'super_admin',
        ]);
    }
}

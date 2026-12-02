@extends('layouts.app')

@section('title', 'SMS Settings')

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-3xl mx-auto px-4 space-y-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">SMS Settings</h1>
            <p class="mt-1 text-sm text-gray-600">Notify.lk credentials, segment price, and SMS credit wallet. Only Super Admin can change these.</p>
        </div>

        @if(session('success'))
            <div class="rounded border border-green-300 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded border border-red-300 bg-red-50 px-4 py-3 text-red-800">{{ $errors->first() }}</div>
        @endif

        {{-- Wallet --}}
        <div class="rounded-xl border {{ $walletLow ? 'border-amber-300 bg-amber-50' : 'border-gray-200 bg-white' }} p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900"><i class="fas fa-wallet mr-2 text-amber-600"></i>SMS credit wallet</h2>
                    <p class="mt-1 text-xs text-gray-600">Each delivered SMS deducts segments × cost per segment. When the balance is Rs. 0.00, no SMS can be sent.</p>
                </div>
                <div class="text-right">
                    <div class="text-xs uppercase tracking-wide text-gray-500">Current balance</div>
                    <div class="text-3xl font-bold {{ $walletBalance <= 0 ? 'text-red-700' : ($walletLow ? 'text-amber-700' : 'text-emerald-700') }}">
                        Rs. {{ number_format($walletBalance, 2) }}
                    </div>
                    <div class="text-xs text-gray-500">Low warning at Rs. {{ number_format($walletThreshold, 2) }}</div>
                </div>
            </div>

            @if($walletBalance <= 0)
                <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
                    <i class="fas fa-ban mr-1"></i> Wallet is empty. Top up below before anyone can send SMS.
                </div>
            @elseif($walletLow)
                <div class="mt-3 rounded-lg border border-amber-200 bg-white/70 px-3 py-2 text-sm text-amber-900">
                    <i class="fas fa-exclamation-triangle mr-1"></i> Balance is low. Top up soon so bill, receipt and custom SMS keep working.
                </div>
            @endif

            <form method="POST" action="{{ route('sms.settings.top-up') }}" class="mt-4 grid grid-cols-1 gap-3 border-t border-amber-200/60 pt-4 sm:grid-cols-3">
                @csrf
                <label class="block text-sm sm:col-span-1">Top-up amount (LKR)
                    <div class="mt-1 flex items-center gap-2">
                        <span class="text-gray-500">Rs.</span>
                        <input type="number" name="amount" step="0.01" min="0.01" max="10000000" required
                               value="{{ old('amount') }}"
                               class="w-full rounded border-gray-300 @error('amount') border-red-400 @enderror"
                               placeholder="e.g. 5000">
                    </div>
                </label>
                <label class="block text-sm sm:col-span-1">Note (optional)
                    <input name="note" value="{{ old('note') }}" maxlength="255" placeholder="e.g. December Notify.lk recharge"
                           class="mt-1 w-full rounded border-gray-300">
                </label>
                <div class="flex items-end">
                    <button class="w-full rounded-md bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-700">
                        <i class="fas fa-plus-circle mr-1"></i>Top up credit
                    </button>
                </div>
            </form>
        </div>

        <form method="POST" action="{{ route('sms.settings.update') }}" class="bg-white rounded-lg border p-4 space-y-4">
            @csrf
            @method('PUT')
            <label class="block text-sm">User ID
                <input name="user_id" value="{{ old('user_id', $userId) }}" class="mt-1 w-full rounded border-gray-300">
            </label>
            <label class="block text-sm">API key
                <input type="password" name="api_key" class="mt-1 w-full rounded border-gray-300" placeholder="{{ $hasApiKey ? 'Saved key is hidden' : 'Enter the Notify.lk API key' }}">
            </label>
            <label class="block text-sm">Sender ID
                <input name="sender_id" value="{{ old('sender_id', $senderId) }}" class="mt-1 w-full rounded border-gray-300">
            </label>
            <div class="text-sm">
                <label class="block text-gray-700" for="cost_per_segment">Cost per SMS segment (LKR)</label>
                <div class="mt-1 flex items-center gap-2">
                    <span class="text-gray-500">Rs.</span>
                    <input type="number" id="cost_per_segment" name="cost_per_segment" step="0.01" min="0" max="1000" required
                           value="{{ old('cost_per_segment', number_format($cost, 2, '.', '')) }}"
                           class="w-32 rounded border-gray-300 @error('cost_per_segment') border-red-400 @enderror">
                </div>
                @error('cost_per_segment')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                <input name="rate_note" value="{{ old('rate_note') }}" maxlength="255" placeholder="Reason for a rate change (optional)"
                       class="mt-2 w-full rounded border-gray-300 text-sm">
                <p class="mt-1 text-xs text-gray-500">New messages use the new rate; messages already sent keep the rate they were sent at.</p>
            </div>
            <div class="text-sm">
                <label class="block text-gray-700" for="wallet_low_threshold">Low balance warning (LKR)</label>
                <div class="mt-1 flex items-center gap-2">
                    <span class="text-gray-500">Rs.</span>
                    <input type="number" id="wallet_low_threshold" name="wallet_low_threshold" step="0.01" min="0" max="1000000" required
                           value="{{ old('wallet_low_threshold', number_format($walletThreshold, 2, '.', '')) }}"
                           class="w-32 rounded border-gray-300">
                </div>
                <p class="mt-1 text-xs text-gray-500">Staff see an on-screen notice when the wallet is at or below this amount (and when it is empty).</p>
            </div>
            <label class="text-sm">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $enabled)) class="rounded border-gray-300">
                Sending is enabled
            </label>
            <button class="rounded bg-blue-600 px-4 py-2 text-sm text-white">Save settings</button>
        </form>

        <div class="rounded-lg border bg-white">
            <div class="border-b px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900"><i class="fas fa-receipt mr-2 text-amber-600"></i>Wallet history</h2>
                    <p class="text-xs text-gray-500">Top-ups and charges from sent SMS, newest first.</p>
                </div>
                <a href="{{ route('sms.topups') }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
                    <i class="fas fa-wallet mr-1"></i>Full top-up history
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-2 text-left">Date &amp; time</th>
                            <th class="px-4 py-2 text-left">Type</th>
                            <th class="px-4 py-2 text-right">Amount</th>
                            <th class="px-4 py-2 text-right">Balance after</th>
                            <th class="px-4 py-2 text-left">By / note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($walletEntries as $row)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-2 text-gray-700">{{ $row->created_at->format('d M Y, h:i A') }}</td>
                                <td class="px-4 py-2">
                                    @if($row->type === 'topup')
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Top-up</span>
                                    @elseif($row->type === 'charge')
                                        <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-800">Charge</span>
                                    @else
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">{{ ucfirst($row->type) }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-2 text-right font-medium {{ $row->amount >= 0 ? 'text-emerald-700' : 'text-gray-900' }}">
                                    {{ $row->amount >= 0 ? '+' : '' }}Rs. {{ number_format($row->amount, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-2 text-right text-gray-700">Rs. {{ number_format($row->balance_after, 2) }}</td>
                                <td class="px-4 py-2 text-gray-600">
                                    <div>{{ $row->user_name ?: 'System' }}</div>
                                    <div class="text-xs text-gray-500">{{ $row->note ?: '—' }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">No top-ups or charges yet. Add credit above to start sending.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($walletEntryCount > $walletEntries->count())
                <div class="border-t px-4 py-2 text-xs text-gray-500">Showing the latest {{ $walletEntries->count() }} of {{ $walletEntryCount }} entries.</div>
            @endif
        </div>

        <div class="rounded-lg border bg-white">
            <div class="border-b px-4 py-3">
                <h2 class="text-sm font-semibold text-gray-900"><i class="fas fa-history mr-2 text-gray-500"></i>SMS cost history</h2>
                <p class="text-xs text-gray-500">Every change to the cost per segment, newest first.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-2 text-left">Date &amp; time</th>
                            <th class="px-4 py-2 text-right">Was</th>
                            <th class="px-4 py-2 text-right">New rate</th>
                            <th class="px-4 py-2 text-left">Changed by</th>
                            <th class="px-4 py-2 text-left">Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($rateHistory as $row)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-4 py-2 text-gray-700">{{ $row->created_at->format('d M Y, h:i A') }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right text-gray-500">{{ $row->previous_rate !== null ? 'Rs. '.number_format($row->previous_rate, 2) : '-' }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right font-semibold text-gray-900">Rs. {{ number_format($row->rate, 2) }}@if($loop->first) <span class="ml-1 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">Current</span>@endif</td>
                                <td class="px-4 py-2 text-gray-700">{{ $row->changed_by_name ?: 'System' }}</td>
                                <td class="px-4 py-2 text-gray-500">{{ $row->note ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">No changes recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($rateHistoryCount > $rateHistory->count())
                <div class="border-t px-4 py-2 text-xs text-gray-500">Showing the latest {{ $rateHistory->count() }} of {{ $rateHistoryCount }} changes.</div>
            @endif
        </div>
    </div>
</div>
@endsection

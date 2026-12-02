@extends('layouts.app')

@section('title', 'SMS Top Up History')

@php
    $input = 'w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm';
    $money = fn ($v) => 'Rs. '.number_format((float) $v, 2);
@endphp

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if(session('success'))
            <div class="rounded border border-green-300 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
        @endif

        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="bg-gradient-to-r from-emerald-600 to-emerald-700 px-6 py-4 rounded-t-lg flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center">
                    <i class="fas fa-wallet text-white text-2xl mr-3"></i>
                    <div>
                        <h1 class="text-2xl font-bold text-white">SMS Top Up History</h1>
                        <p class="text-sm text-emerald-100">Credit added to the SMS wallet (newest first)</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('sms.usage') }}" class="bg-white/15 hover:bg-white/25 text-white px-4 py-2 rounded-md font-medium text-sm">
                        <i class="fas fa-coins mr-2"></i>Usage &amp; Cost
                    </a>
                    @if($isSuperAdmin)
                        <a href="{{ route('sms.settings') }}" class="bg-white text-emerald-700 hover:bg-emerald-50 px-4 py-2 rounded-md font-medium text-sm">
                            <i class="fas fa-plus-circle mr-2"></i>Top up credit
                        </a>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('sms.topups') }}" class="p-6 bg-gray-50 border-b border-gray-200">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date from</label>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date to</label>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="{{ $input }}">
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                            <i class="fas fa-search mr-2"></i>Apply
                        </button>
                        <a href="{{ route('sms.topups') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md text-sm font-medium">
                            <i class="fas fa-times mr-2"></i>Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-lg border {{ $walletBalance <= 0 ? 'border-red-300' : ($walletLow ? 'border-amber-300' : 'border-gray-200') }} p-4">
                <div class="text-xs uppercase text-gray-500">Current wallet balance</div>
                <div class="text-2xl font-bold {{ $walletBalance <= 0 ? 'text-red-700' : ($walletLow ? 'text-amber-700' : 'text-emerald-700') }}">{{ $money($walletBalance) }}</div>
            </div>
            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <div class="text-xs uppercase text-gray-500">Top-ups listed</div>
                <div class="text-2xl font-bold text-gray-900">{{ number_format($topUpCount) }}</div>
            </div>
            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <div class="text-xs uppercase text-gray-500">Total topped up</div>
                <div class="text-2xl font-bold text-emerald-700">{{ $money($totalToppedUp) }}</div>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">#</th>
                            <th class="px-4 py-3 text-left">Date &amp; time</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3 text-right">Balance after</th>
                            <th class="px-4 py-3 text-left">Added by</th>
                            <th class="px-4 py-3 text-left">Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($topups as $row)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $row->id }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-800">{{ $row->created_at->format('d M Y, h:i A') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-emerald-700">+{{ $money($row->amount) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-gray-800">{{ $money($row->balance_after) }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $row->user_name ?: 'System' }}</td>
                                <td class="px-4 py-3 text-gray-600">
                                    {{ $row->note ?: '—' }}
                                    @if(stripos((string) $row->note, 'initial') !== false)
                                        <span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-emerald-800">Initial</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-gray-400">
                                    No top-ups yet.
                                    @if($isSuperAdmin)
                                        <a href="{{ route('sms.settings') }}" class="text-emerald-700 hover:underline">Add credit in SMS Settings</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($topups->hasPages())
                <div class="border-t px-4 py-3">{{ $topups->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

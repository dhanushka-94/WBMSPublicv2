@extends('layouts.app')

@section('content')
@php
    $displayNotes = trim(preg_replace('/\s*Imported from customer-readings-payments\.xlsx\.\s*Sheet name:.*$/i', '', (string) $customer->notes));
    $statusClass = match ($customer->status) {
        'active' => 'bg-emerald-100 text-emerald-800',
        'suspended' => 'bg-amber-100 text-amber-800',
        'disconnected' => 'bg-red-100 text-red-800',
        default => 'bg-gray-100 text-gray-800',
    };
    $canEditWallet = in_array(auth()->user()->role, ['admin', 'super_admin'], true);
    $historyChips = [
        'all' => 'All',
        'reading' => 'Readings',
        'bill' => 'Bills',
        'payment' => 'Payments',
        'wallet' => 'Wallet',
        'connection' => 'Connection',
    ];
    $typeBadge = [
        'reading' => 'bg-violet-100 text-violet-800',
        'bill' => 'bg-orange-100 text-orange-800',
        'payment' => 'bg-emerald-100 text-emerald-800',
        'wallet' => 'bg-teal-100 text-teal-800',
        'connection' => 'bg-slate-200 text-slate-800',
    ];
@endphp
<div class="min-h-screen bg-slate-50 pb-10">
    {{-- Sticky Who + Now --}}
    <div class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 shadow-sm backdrop-blur">
        <div class="mx-auto max-w-5xl px-4 py-3 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div class="flex min-w-0 items-start gap-3">
                    @if($customer->profile_photo)
                        <img class="h-14 w-14 shrink-0 cursor-pointer rounded-full object-cover ring-2 ring-slate-200" src="{{ $customer->profile_photo_url }}" alt="{{ $customer->full_name }}" data-lightbox>
                    @else
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-slate-200 text-slate-500">
                            <i class="fas fa-user"></i>
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="truncate text-xl font-semibold text-slate-900 sm:text-2xl">{{ $customer->full_name }}</h1>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClass }}">{{ ucfirst($customer->status) }}</span>
                        </div>
                        <p class="mt-0.5 font-mono text-sm text-slate-600">
                            {{ $customer->account_number }}
                            @if($customer->meter_number)
                                · Meter {{ $customer->meter_number }}
                            @endif
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $customer->customerType->name ?? 'Customer' }}
                            · {{ $customer->division->name ?? 'No division' }}
                            · {{ $customer->phone ?: 'No phone' }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="#tools" class="inline-flex items-center rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700"
                       onclick="window.dispatchEvent(new CustomEvent('customer-tool', { detail: 'pay' }))">
                        <i class="fas fa-hand-holding-usd mr-2"></i>Take payment
                    </a>
                    <a href="{{ route('customers.edit', $customer) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Edit</a>
                    @if(auth()->user()->isSuperAdmin())
                        <div x-data="{ open: false, answer: '' }" class="relative">
                            <button type="button" @click="open = true; answer = ''" class="inline-flex items-center rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Delete</button>
                            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="open = false">
                                <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl" @click.outside="open = false">
                                    <h3 class="text-lg font-semibold text-slate-900">Delete this customer?</h3>
                                    <p class="mt-2 text-sm text-slate-600">
                                        This permanently removes <strong>{{ $customer->full_name }}</strong>
                                        (<span class="font-mono">{{ $customer->account_number }}</span>).
                                    </p>
                                    <p class="mt-3 text-sm font-medium text-slate-800">
                                        Solve to confirm:
                                        <span class="tabular-nums">{{ $deleteChallengeA }} + {{ $deleteChallengeB }} = ?</span>
                                    </p>
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="mt-4 space-y-3">
                                        @csrf
                                        @method('DELETE')
                                        <input type="number" name="delete_confirm_answer" x-model="answer" required autofocus
                                               class="w-full rounded-md border-slate-300 text-sm" placeholder="Enter the answer" inputmode="numeric">
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="open = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                                            <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Delete customer</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                    <a href="{{ route('customers.index') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Back</a>
                </div>
            </div>

            <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                <div class="rounded-lg bg-amber-50 px-3 py-2">
                    <p class="text-[11px] font-medium uppercase tracking-wide text-amber-700">Outstanding</p>
                    <p class="text-lg font-semibold tabular-nums text-amber-950">Rs. {{ number_format($outstandingBalance, 2) }}</p>
                </div>
                <div class="rounded-lg bg-teal-50 px-3 py-2">
                    <p class="text-[11px] font-medium uppercase tracking-wide text-teal-700">Wallet</p>
                    <p class="text-lg font-semibold tabular-nums text-teal-950">Rs. {{ number_format($customer->wallet_balance, 2) }}</p>
                </div>
                <div class="rounded-lg bg-slate-100 px-3 py-2">
                    <p class="text-[11px] font-medium uppercase tracking-wide text-slate-600">Last bill</p>
                    <p class="text-lg font-semibold tabular-nums text-slate-900">{{ $lastBill ? 'Rs. '.number_format($lastBill->total_amount, 2) : '—' }}</p>
                </div>
                <div class="rounded-lg bg-violet-50 px-3 py-2">
                    <p class="text-[11px] font-medium uppercase tracking-wide text-violet-700">Current reading</p>
                    <p class="text-lg font-semibold tabular-nums text-violet-950">@if($currentReading)@units($currentReading->current_reading)@else—@endif</p>
                </div>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-5xl px-4 pt-5 sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-4 rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-green-800">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-red-800">{{ session('error') }}</div>
        @endif
        @php($walletErrors = $errors->getBag('wallet'))
        @if($walletErrors->any())
            <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-red-800">
                <p class="font-semibold">The wallet was not changed.</p>
                <ul class="mt-1 list-disc pl-5 text-sm">
                    @foreach($walletErrors->all() as $walletError)
                        <li>{{ $walletError }}</li>
                    @endforeach
                </ul>
                <a href="#tools" class="mt-2 inline-block text-sm font-medium underline"
                   onclick="window.dispatchEvent(new CustomEvent('customer-tool', { detail: 'wallet' }))">Go to wallet</a>
            </div>
        @endif

        {{-- Starting + location snapshot --}}
        <section class="mb-5 grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm lg:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Starting position</p>
                <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2">
                    <span>
                        Initial reading:
                        <strong class="tabular-nums text-slate-900">
                            @if(!is_null($startingInitialReading))
                                @units($startingInitialReading)
                            @elseif($startingMeters->isNotEmpty())
                                @foreach($startingMeters as $m)
                                    {{ $m->meter_number }} @units($m->initial_reading)@if(!$loop->last), @endif
                                @endforeach
                            @else
                                —
                            @endif
                        </strong>
                    </span>
                    <span>
                        Opening outstanding:
                        <strong class="tabular-nums text-slate-900">
                            @if($startingOpeningOutstanding > 0)
                                Rs. {{ number_format($startingOpeningOutstanding, 2) }}
                                @if($startingOpeningRemaining > 0)
                                    <span class="font-normal text-amber-700">(Rs. {{ number_format($startingOpeningRemaining, 2) }} left)</span>
                                @else
                                    <span class="font-normal text-emerald-700">(paid)</span>
                                @endif
                            @else
                                Rs. 0.00
                            @endif
                        </strong>
                    </span>
                    <span>
                        Connection: <strong class="text-slate-900">{{ ucfirst($customer->status) }}</strong>
                        @if($customer->connection_date)
                            <span class="text-slate-500">since {{ $customer->connection_date->format('Y-m-d') }}</span>
                        @endif
                    </span>
                    @if($openingBills->isNotEmpty())
                        <span class="text-slate-500">
                            @foreach($openingBills as $ob)
                                <a href="{{ route('bills.show', $ob) }}" class="text-blue-700 hover:underline">{{ $ob->bill_number }}</a>@if(!$loop->last), @endif
                            @endforeach
                        </span>
                    @endif
                </div>
                @if($customer->address)
                    <p class="mt-3 text-sm text-slate-600">
                        <i class="fas fa-home mr-1 text-slate-400"></i>
                        {{ $customer->address }}@if($customer->city), {{ $customer->city }}@endif @if($customer->postal_code){{ $customer->postal_code }}@endif
                    </p>
                @endif
            </div>

            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">GPS / location</p>
                @if($metersWithGps->isEmpty())
                    <p class="mt-2 text-slate-500">No GPS on this customer’s meters yet.</p>
                    @if($activeMeters->isNotEmpty())
                        <a href="{{ route('customers.meters', $customer) }}" class="mt-2 inline-block text-sm font-medium text-blue-700 hover:underline">Manage meters</a>
                    @endif
                @else
                    <ul class="mt-2 space-y-2">
                        @foreach($metersWithGps as $gpsMeter)
                            <li class="rounded-lg bg-slate-50 px-3 py-2">
                                <p class="font-medium text-slate-900">{{ $gpsMeter->meter_number }}</p>
                                <p class="font-mono text-xs text-slate-600">{{ number_format((float) $gpsMeter->latitude, 6) }}, {{ number_format((float) $gpsMeter->longitude, 6) }}</p>
                                @if($gpsMeter->location_notes)
                                    <p class="mt-1 text-xs text-slate-500">{{ $gpsMeter->location_notes }}</p>
                                @endif
                                <a href="{{ $gpsMeter->google_maps_url }}" target="_blank" rel="noopener" class="mt-1 inline-block text-xs font-medium text-blue-700 hover:underline">Open in Google Maps</a>
                            </li>
                        @endforeach
                    </ul>
                    @if($metersWithGps->count() === 1 && $mapsKey)
                        @php($mapMeter = $metersWithGps->first())
                        <div class="mt-3 overflow-hidden rounded-lg border border-slate-200">
                            <iframe
                                title="Meter location map"
                                width="100%"
                                height="160"
                                style="border:0"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                src="https://www.google.com/maps/embed/v1/place?key={{ $mapsKey }}&q={{ $mapMeter->latitude }},{{ $mapMeter->longitude }}&zoom=17">
                            </iframe>
                        </div>
                    @endif
                @endif
            </div>
        </section>

        {{-- History --}}
        <section id="history" class="mb-8 scroll-mt-28 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">History</h2>
                        <p class="text-sm text-slate-500">Filter by type, date, or search — newest first</p>
                    </div>
                    <p class="text-xs text-slate-500">{{ number_format($historyItems->total()) }} events</p>
                </div>

                <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Type filter</p>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    @foreach($historyChips as $key => $label)
                        <a href="{{ route('customers.show', array_merge(
                                ['customer' => $customer],
                                $key === 'all' ? [] : ['history' => $key],
                                $historyFilters['history_q'] !== '' ? ['history_q' => $historyFilters['history_q']] : [],
                                $historyFilters['history_year'] > 0 ? ['history_year' => $historyFilters['history_year']] : [],
                                $historyFilters['history_month'] > 0 ? ['history_month' => $historyFilters['history_month']] : [],
                                $tool !== 'pay' ? ['tool' => $tool] : []
                            )) }}#history"
                           class="whitespace-nowrap rounded-full px-3 py-1.5 text-sm font-medium {{ $historyFilter === $key ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Year</p>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    <a href="{{ route('customers.show', array_merge(['customer' => $customer], array_filter([
                            'history' => $historyFilter !== 'all' ? $historyFilter : null,
                            'history_q' => $historyFilters['history_q'] !== '' ? $historyFilters['history_q'] : null,
                            'tool' => $tool !== 'pay' ? $tool : null,
                        ]))) }}#history"
                       class="rounded-full px-3 py-1.5 text-sm font-medium {{ $historyFilters['history_year'] === 0 ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">All years</a>
                    @foreach($historyYearOptions as $yearOption)
                        <a href="{{ route('customers.show', array_merge(['customer' => $customer], array_filter([
                                'history' => $historyFilter !== 'all' ? $historyFilter : null,
                                'history_q' => $historyFilters['history_q'] !== '' ? $historyFilters['history_q'] : null,
                                'history_year' => $yearOption,
                                'history_month' => $historyFilters['history_month'] > 0 ? $historyFilters['history_month'] : null,
                                'tool' => $tool !== 'pay' ? $tool : null,
                            ]))) }}#history"
                           class="rounded-full px-3 py-1.5 text-sm font-medium {{ $historyFilters['history_year'] === (int) $yearOption ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ $yearOption }}</a>
                    @endforeach
                </div>

                <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Month</p>
                <div class="mt-1.5 flex flex-wrap gap-1.5">
                    <a href="{{ route('customers.show', array_merge(['customer' => $customer], array_filter([
                            'history' => $historyFilter !== 'all' ? $historyFilter : null,
                            'history_q' => $historyFilters['history_q'] !== '' ? $historyFilters['history_q'] : null,
                            'history_year' => $historyFilters['history_year'] > 0 ? $historyFilters['history_year'] : null,
                            'tool' => $tool !== 'pay' ? $tool : null,
                        ]))) }}#history"
                       class="rounded-full px-3 py-1.5 text-sm font-medium {{ $historyFilters['history_month'] === 0 ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">All months</a>
                    <a href="{{ route('customers.show', array_merge(['customer' => $customer], array_filter([
                            'history' => $historyFilter !== 'all' ? $historyFilter : null,
                            'history_q' => $historyFilters['history_q'] !== '' ? $historyFilters['history_q'] : null,
                            'history_year' => $historyThisMonth['year'],
                            'history_month' => $historyThisMonth['month'],
                            'tool' => $tool !== 'pay' ? $tool : null,
                        ]))) }}#history"
                       class="rounded-full px-3 py-1.5 text-sm font-medium {{ $historyFilters['history_year'] === $historyThisMonth['year'] && $historyFilters['history_month'] === $historyThisMonth['month'] ? 'bg-teal-700 text-white' : 'bg-teal-50 text-teal-800 hover:bg-teal-100' }}">This month</a>
                    <a href="{{ route('customers.show', array_merge(['customer' => $customer], array_filter([
                            'history' => $historyFilter !== 'all' ? $historyFilter : null,
                            'history_q' => $historyFilters['history_q'] !== '' ? $historyFilters['history_q'] : null,
                            'history_year' => $historyLastMonth['year'],
                            'history_month' => $historyLastMonth['month'],
                            'tool' => $tool !== 'pay' ? $tool : null,
                        ]))) }}#history"
                       class="rounded-full px-3 py-1.5 text-sm font-medium {{ $historyFilters['history_year'] === $historyLastMonth['year'] && $historyFilters['history_month'] === $historyLastMonth['month'] ? 'bg-teal-700 text-white' : 'bg-teal-50 text-teal-800 hover:bg-teal-100' }}">Last month</a>
                    @foreach($historyMonthNames as $monthNum => $monthLabel)
                        <a href="{{ route('customers.show', array_merge(['customer' => $customer], array_filter([
                                'history' => $historyFilter !== 'all' ? $historyFilter : null,
                                'history_q' => $historyFilters['history_q'] !== '' ? $historyFilters['history_q'] : null,
                                'history_year' => $historyFilters['history_year'] > 0 ? $historyFilters['history_year'] : $historyThisMonth['year'],
                                'history_month' => $monthNum,
                                'tool' => $tool !== 'pay' ? $tool : null,
                            ]))) }}#history"
                           class="rounded-full px-3 py-1.5 text-sm font-medium {{ $historyFilters['history_month'] === $monthNum ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ $monthLabel }}</a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('customers.show', $customer) }}#history" class="mt-3 grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 sm:grid-cols-2 lg:grid-cols-5">
                    @if($historyFilter !== 'all')
                        <input type="hidden" name="history" value="{{ $historyFilter }}">
                    @endif
                    @if($historyFilters['history_year'] > 0)
                        <input type="hidden" name="history_year" value="{{ $historyFilters['history_year'] }}">
                    @endif
                    @if($historyFilters['history_month'] > 0)
                        <input type="hidden" name="history_month" value="{{ $historyFilters['history_month'] }}">
                    @endif
                    @if($tool !== 'pay')
                        <input type="hidden" name="tool" value="{{ $tool }}">
                    @endif
                    <div class="lg:col-span-2">
                        <label for="history_q" class="mb-1 block text-xs font-medium text-slate-500">Search</label>
                        <input type="text" name="history_q" id="history_q" value="{{ $historyFilters['history_q'] }}" placeholder="Bill no, receipt, reason…" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="history_from" class="mb-1 block text-xs font-medium text-slate-500">From</label>
                        <input type="date" name="history_from" id="history_from" value="{{ $historyFilters['history_from'] }}" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="history_to" class="mb-1 block text-xs font-medium text-slate-500">To</label>
                        <input type="date" name="history_to" id="history_to" value="{{ $historyFilters['history_to'] }}" class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Apply</button>
                        <a href="{{ route('customers.show', $customer) }}#history" class="rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Clear</a>
                    </div>
                </form>
                @if($historyFilters['history_year'] > 0 || $historyFilters['history_from'] !== '')
                    <p class="mt-2 text-xs text-slate-500">
                        Showing
                        @if($historyFilters['history_month'] > 0)
                            {{ $historyMonthNames[$historyFilters['history_month']] ?? $historyFilters['history_month'] }} {{ $historyFilters['history_year'] }}
                        @elseif($historyFilters['history_year'] > 0)
                            all of {{ $historyFilters['history_year'] }}
                        @else
                            {{ $historyFilters['history_from'] }} → {{ $historyFilters['history_to'] ?: '…' }}
                        @endif
                    </p>
                @endif
            </div>

            <ul class="divide-y divide-slate-100">
                @forelse($historyItems as $item)
                    <li class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4 sm:px-5">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide {{ $typeBadge[$item['type']] ?? 'bg-slate-100 text-slate-700' }}">
                                    {{ $item['type'] }}
                                </span>
                                <time class="text-xs tabular-nums text-slate-500">{{ $item['at']->format('Y-m-d H:i') }}</time>
                            </div>
                            <p class="mt-1 font-medium text-slate-900">
                                @if($item['url'])
                                    <a href="{{ $item['url'] }}" class="hover:text-blue-700 hover:underline">{{ $item['title'] }}</a>
                                @else
                                    {{ $item['title'] }}
                                @endif
                            </p>
                            @if($item['detail'] !== '')
                                <p class="mt-0.5 text-sm text-slate-600">{{ $item['detail'] }}</p>
                            @endif
                        </div>
                        <div class="shrink-0 text-left sm:text-right">
                            @if(!is_null($item['amount']))
                                <p class="font-semibold tabular-nums {{ $item['type'] === 'wallet' && $item['amount'] < 0 ? 'text-red-700' : 'text-slate-900' }}">
                                    @if($item['type'] === 'wallet')
                                        {{ $item['amount'] >= 0 ? '+' : '-' }}Rs. {{ number_format(abs($item['amount']), 2) }}
                                    @else
                                        Rs. {{ number_format($item['amount'], 2) }}
                                    @endif
                                </p>
                            @elseif(!is_null($item['units']))
                                @php($historyUnits = (float) $item['units'])
                                <p class="font-semibold tabular-nums text-violet-800">@units($historyUnits) units</p>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="px-4 py-12 text-center text-slate-500">No history for this filter.</li>
                @endforelse
            </ul>

            @if($historyItems->hasPages())
                <div class="border-t border-slate-200 px-4 py-3">{{ $historyItems->withQueryString()->links() }}</div>
            @endif
        </section>

        {{-- Tools --}}
        <section id="tools" class="scroll-mt-28" x-data="{ tool: @js($tool) }"
                 @customer-tool.window="tool = $event.detail; document.getElementById('tools')?.scrollIntoView({ behavior: 'smooth' })">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Tools</h2>
                    <p class="text-sm text-slate-500">Pay, wallet, trends, and account details</p>
                </div>
            </div>

            <div class="mb-4 flex gap-1.5 overflow-x-auto">
                <button type="button" @click="tool = 'pay'" :class="tool === 'pay' ? 'bg-teal-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200'" class="whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium">Pay</button>
                <button type="button" @click="tool = 'wallet'" :class="tool === 'wallet' ? 'bg-teal-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200'" class="whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium">Wallet</button>
                <button type="button" @click="tool = 'trends'" :class="tool === 'trends' ? 'bg-teal-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200'" class="whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium">Trends</button>
                <button type="button" @click="tool = 'account'" :class="tool === 'account' ? 'bg-teal-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200'" class="whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium">Account</button>
            </div>

            {{-- Pay --}}
            <div x-show="tool === 'pay'" x-cloak class="overflow-hidden rounded-xl border border-teal-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-teal-100 bg-teal-50 px-5 py-3">
                    <div>
                        <h3 class="font-semibold text-teal-900">Take payment</h3>
                        <p class="text-sm text-teal-800">Extra cash goes to the wallet</p>
                    </div>
                    <a href="{{ route('payments.collect', ['customer' => $customer->id]) }}" class="text-sm font-medium text-teal-800 underline">Full collect page</a>
                </div>
                <form method="POST" action="{{ route('payments.collect.store') }}" class="space-y-4 p-5">
                    @csrf
                    <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                    <input type="hidden" name="redirect_to" value="customer">

                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Pay</th>
                                    <th class="px-3 py-2">Bill</th>
                                    <th class="px-3 py-2">Due</th>
                                    <th class="px-3 py-2 text-right">Balance</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @forelse($openBills as $bill)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <input type="checkbox" name="bill_ids[]" value="{{ $bill->id }}" class="customer-bill-pick rounded border-slate-300 text-teal-600" data-balance="{{ $bill->balance_amount }}" checked>
                                        </td>
                                        <td class="px-3 py-2">
                                            <a href="{{ route('bills.show', $bill) }}" class="font-medium text-blue-700 hover:text-blue-900">{{ $bill->bill_number }}</a>
                                            <div class="text-xs text-slate-500">{{ ucfirst($bill->status) }}</div>
                                        </td>
                                        <td class="px-3 py-2 text-slate-700">{{ optional($bill->due_date)->format('Y-m-d') }}</td>
                                        <td class="px-3 py-2 text-right font-semibold">Rs. {{ number_format($bill->balance_amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-3 py-6 text-center text-slate-500">No open bills. An amount entered below is added to the wallet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="customer_pay_amount" class="mb-1 block text-sm font-medium text-slate-700">Amount (Rs.)</label>
                            <input type="number" name="amount" id="customer_pay_amount" step="0.01" min="0" value="{{ old('amount', $openBills->sum('balance_amount')) }}" class="w-full rounded-md border-slate-300">
                        </div>
                        <div>
                            <label for="customer_pay_method" class="mb-1 block text-sm font-medium text-slate-700">Method</label>
                            <select name="payment_method" id="customer_pay_method" class="w-full rounded-md border-slate-300" required>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank transfer</option>
                                <option value="cheque">Cheque</option>
                                <option value="card">Card</option>
                            </select>
                        </div>
                        <div>
                            <label for="customer_pay_date" class="mb-1 block text-sm font-medium text-slate-700">Date &amp; time</label>
                            <input type="datetime-local" name="payment_date" id="customer_pay_date" value="{{ old('payment_date', now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-md border-slate-300">
                        </div>
                        <div>
                            <label for="customer_pay_reference" class="mb-1 block text-sm font-medium text-slate-700">Reference</label>
                            <input type="text" name="reference" id="customer_pay_reference" value="{{ old('reference') }}" class="w-full rounded-md border-slate-300">
                        </div>
                    </div>

                    <div>
                        <label for="customer_pay_notes" class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
                        <textarea name="notes" id="customer_pay_notes" rows="2" class="w-full rounded-md border-slate-300">{{ old('notes') }}</textarea>
                    </div>

                    @if($customer->wallet_balance > 0)
                        <label class="inline-flex items-center gap-2 text-sm text-slate-800">
                            <input type="checkbox" name="use_wallet" value="1" class="rounded border-slate-300 text-teal-600" {{ old('use_wallet') ? 'checked' : '' }}>
                            Use wallet (Rs. {{ number_format($customer->wallet_balance, 2) }} available)
                        </label>
                    @endif

                    <button type="submit" class="rounded-lg bg-teal-600 px-5 py-2.5 font-semibold text-white hover:bg-teal-700">
                        <i class="fas fa-check mr-2"></i>Save payment
                    </button>
                </form>
            </div>

            {{-- Wallet --}}
            <div x-show="tool === 'wallet'" x-cloak class="overflow-hidden rounded-xl border border-teal-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-teal-100 bg-teal-50 px-5 py-3">
                    <div>
                        <h3 class="font-semibold text-teal-900">Wallet</h3>
                        <p class="text-sm text-teal-800">Credit used on the next bills</p>
                    </div>
                    <p class="text-xl font-bold tabular-nums text-teal-950">Rs. {{ number_format($customer->wallet_balance, 2) }}</p>
                </div>
                <div class="grid grid-cols-1 gap-6 p-5 {{ $canEditWallet ? 'lg:grid-cols-3' : '' }}">
                    <div class="{{ $canEditWallet ? 'lg:col-span-2' : '' }}">
                        <h4 class="mb-2 text-sm font-semibold text-slate-800">Recent wallet lines</h4>
                        <div class="overflow-x-auto rounded-lg border border-slate-200">
                            <table class="min-w-full text-sm">
                                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2">Date</th>
                                        <th class="px-3 py-2">What</th>
                                        <th class="px-3 py-2 text-right">Amount</th>
                                        <th class="px-3 py-2">By</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    @forelse($walletEntries as $entry)
                                        <tr>
                                            <td class="whitespace-nowrap px-3 py-2 text-slate-700">{{ $entry->created_at->format('Y-m-d H:i') }}</td>
                                            <td class="px-3 py-2">
                                                <span class="font-medium {{ $entry->is_manual_adjustment ? 'text-teal-700' : 'text-slate-800' }}">{{ $entry->reason_label }}</span>
                                                @if($entry->payment)
                                                    <div class="text-xs text-slate-500">Receipt {{ $entry->payment->receipt_number }}</div>
                                                @elseif($entry->bill)
                                                    <div class="text-xs text-slate-500">Bill {{ $entry->bill->bill_number }}</div>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-2 text-right font-semibold {{ (float) $entry->amount >= 0 ? 'text-green-700' : 'text-red-700' }}">
                                                {{ (float) $entry->amount >= 0 ? '+' : '-' }}Rs. {{ number_format(abs((float) $entry->amount), 2) }}
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $entry->user->name ?? '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-3 py-6 text-center text-slate-500">No wallet activity yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($walletEntryCount > $walletEntries->count())
                            <p class="mt-2 text-xs text-slate-500">Showing the latest {{ $walletEntries->count() }} of {{ $walletEntryCount }}. Full list is in History → Wallet.</p>
                        @endif
                    </div>

                    @if($canEditWallet)
                        <form method="POST" action="{{ route('customers.wallet.adjust', $customer) }}" class="space-y-4 rounded-lg border border-teal-200 bg-teal-50/40 p-4"
                              onsubmit="return confirm('Save this wallet change? It is kept in the wallet history and the activity log.');">
                            @csrf
                            <h4 class="text-sm font-semibold text-slate-800">Edit wallet</h4>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex cursor-pointer items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm has-[:checked]:border-green-500 has-[:checked]:bg-green-50">
                                    <input type="radio" name="type" value="add" class="text-green-600" {{ old('type', 'add') === 'add' ? 'checked' : '' }}>
                                    <span>Add credit</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm has-[:checked]:border-red-500 has-[:checked]:bg-red-50">
                                    <input type="radio" name="type" value="deduct" class="text-red-600" {{ old('type') === 'deduct' ? 'checked' : '' }}>
                                    <span>Deduct credit</span>
                                </label>
                            </div>
                            <div>
                                <label for="wallet_amount" class="mb-1 block text-sm font-medium text-slate-700">Amount (Rs.)</label>
                                <input type="number" name="amount" id="wallet_amount" step="0.01" min="0.01" value="{{ old('amount') }}" required class="w-full rounded-md border-slate-300">
                            </div>
                            <div>
                                <label for="wallet_reason" class="mb-1 block text-sm font-medium text-slate-700">Reason (required)</label>
                                <textarea name="reason" id="wallet_reason" rows="2" maxlength="200" required placeholder="e.g. Refund of a wrong bill, correction after audit" class="w-full rounded-md border-slate-300">{{ old('reason') }}</textarea>
                            </div>
                            <button type="submit" class="w-full rounded-lg bg-teal-700 px-5 py-2.5 font-semibold text-white hover:bg-teal-800">
                                <i class="fas fa-save mr-2"></i>Save wallet change
                            </button>
                        </form>
                    @else
                        <p class="text-xs text-slate-500">Only an Admin or Super Admin can change a wallet.</p>
                    @endif
                </div>
            </div>

            {{-- Trends --}}
            <div x-show="tool === 'trends'" x-cloak class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-3">
                        <h3 class="font-semibold text-slate-900">{{ $chartYear }} bills &amp; payments</h3>
                    </div>
                    <div class="p-5">
                        <div class="relative h-72">
                            <canvas id="customerYearMoneyChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-3">
                        <h3 class="font-semibold text-slate-900">{{ $chartYear }} water use</h3>
                    </div>
                    <div class="p-5">
                        <div class="relative h-72">
                            <canvas id="customerYearUsageChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Account --}}
            <div x-show="tool === 'account'" x-cloak class="space-y-5">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-3">
                        <h3 class="font-semibold text-slate-900">Account &amp; personal</h3>
                    </div>
                    <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                        <div>
                            <p class="text-xs uppercase text-slate-500">Account number</p>
                            <p class="mt-1 font-semibold text-blue-700">{{ $customer->account_number }}</p>
                        </div>
                        @if($customer->reference_number)
                            <div>
                                <p class="text-xs uppercase text-slate-500">Reference</p>
                                <p class="mt-1 text-slate-900">{{ $customer->reference_number }}</p>
                            </div>
                        @endif
                        @if($customer->meter_number)
                            <div>
                                <p class="text-xs uppercase text-slate-500">Meter number</p>
                                <p class="mt-1 text-slate-900">{{ $customer->meter_number }}</p>
                            </div>
                        @endif
                        <div>
                            <p class="text-xs uppercase text-slate-500">Connection date</p>
                            <p class="mt-1 text-slate-900">{{ $customer->connection_date?->format('M d, Y') ?? 'Not set' }}</p>
                        </div>
                        @if($customer->email)
                            <div>
                                <p class="text-xs uppercase text-slate-500">Email</p>
                                <p class="mt-1 text-slate-900">{{ $customer->email }}</p>
                            </div>
                        @endif
                        <div>
                            <p class="text-xs uppercase text-slate-500">Phone</p>
                            <p class="mt-1 text-slate-900">{{ $customer->phone ?: '—' }}</p>
                        </div>
                        @if($customer->phone_two)
                            <div>
                                <p class="text-xs uppercase text-slate-500">Phone (secondary)</p>
                                <p class="mt-1 text-slate-900">{{ $customer->phone_two }}</p>
                            </div>
                        @endif
                        @if($customer->nic)
                            <div>
                                <p class="text-xs uppercase text-slate-500">NIC</p>
                                <p class="mt-1 text-slate-900">{{ $customer->nic }}</p>
                            </div>
                        @endif
                        @if($customer->epf_number)
                            <div>
                                <p class="text-xs uppercase text-slate-500">EPF</p>
                                <p class="mt-1 text-slate-900">{{ $customer->epf_number }}</p>
                            </div>
                        @endif
                        @if($customer->deposit_amount > 0)
                            <div>
                                <p class="text-xs uppercase text-slate-500">Deposit</p>
                                <p class="mt-1 text-slate-900">Rs. {{ number_format($customer->deposit_amount, 2) }}</p>
                            </div>
                        @endif
                        @if($customer->address)
                            <div class="md:col-span-2">
                                <p class="text-xs uppercase text-slate-500">Address</p>
                                <p class="mt-1 text-slate-900">
                                    {{ $customer->address }}
                                    @if($customer->city), {{ $customer->city }}@endif
                                    @if($customer->postal_code) {{ $customer->postal_code }}@endif
                                </p>
                            </div>
                        @endif
                        @if($customer->guarantor)
                            <div class="md:col-span-2">
                                <p class="text-xs uppercase text-slate-500">Guarantor</p>
                                <p class="mt-1 text-slate-900">{{ $customer->guarantor->full_name }} ({{ $customer->guarantor->relationship }})</p>
                            </div>
                        @endif
                        @if($displayNotes !== '')
                            <div class="md:col-span-2">
                                <p class="text-xs uppercase text-slate-500">Notes</p>
                                <p class="mt-1 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">{{ $displayNotes }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="font-semibold text-slate-900">Connection</h3>
                    <p class="mt-1 text-sm text-slate-600">Status: <span class="font-medium">{{ ucfirst($customer->status) }}</span></p>
                    <form method="POST" action="{{ $customer->status === 'disconnected' ? route('customers.reconnect', $customer) : route('customers.disconnect', $customer) }}" class="mt-4 grid grid-cols-1 items-end gap-3 md:grid-cols-4">
                        @csrf
                        <div>
                            <label class="block text-xs text-slate-500">Date</label>
                            <input type="date" name="event_date" value="{{ now()->toDateString() }}" class="mt-1 w-full rounded-md border-slate-300 text-sm" required>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs text-slate-500">Reason</label>
                            <input type="text" name="reason" class="mt-1 w-full rounded-md border-slate-300 text-sm" required>
                        </div>
                        <button class="rounded-md px-4 py-2 text-sm text-white {{ $customer->status === 'disconnected' ? 'bg-emerald-600' : 'bg-red-600' }}">
                            {{ $customer->status === 'disconnected' ? 'Reconnect' : 'Disconnect' }}
                        </button>
                    </form>
                </div>

                @if($activeMeters->count() > 0)
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
                            <h3 class="font-semibold text-slate-900">Water meters ({{ $activeMeters->count() }})</h3>
                            <a href="{{ route('customers.meters', $customer) }}" class="text-sm font-medium text-blue-700 hover:underline">Manage meters</a>
                        </div>
                        <div class="space-y-3 p-5">
                            @foreach($activeMeters as $meter)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 p-4">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $meter->meter_number }}</p>
                                        <p class="text-sm text-slate-500">
                                            {{ $meter->meter_brand }} {{ $meter->meter_model }}
                                            ({{ $meter->meter_size }}mm {{ ucfirst($meter->meter_type) }})
                                        </p>
                                        @if($meter->location_notes)
                                            <p class="mt-1 text-sm text-slate-600">{{ $meter->location_notes }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right">
                                        <p class="text-lg font-bold tabular-nums text-violet-700">@units($meter->current_reading)</p>
                                        <p class="text-xs text-slate-500">Current · initial @units($meter->initial_reading)</p>
                                        @if($meter->hasLocation())
                                            <a href="{{ $meter->google_maps_url }}" target="_blank" rel="noopener" class="mt-1 inline-block text-xs font-medium text-blue-700 hover:underline">GPS {{ number_format((float) $meter->latitude, 5) }}, {{ number_format((float) $meter->longitude, 5) }}</a>
                                        @else
                                            <p class="mt-1 text-xs text-slate-400">No GPS</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    @if($customer->profile_photo)
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white p-5 text-center shadow-sm">
                            <h3 class="font-semibold text-slate-900">Profile photo</h3>
                            <img src="{{ $customer->profile_photo_url }}" alt="{{ $customer->full_name }}" class="mx-auto mt-3 h-40 w-40 cursor-pointer rounded-full object-cover ring-2 ring-slate-200" data-lightbox>
                        </div>
                    @endif
                    @if($customer->qr_code_url)
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white p-5 text-center shadow-sm">
                            <h3 class="font-semibold text-slate-900">QR code</h3>
                            <img src="{{ $customer->qr_code_url }}" alt="QR code for {{ $customer->account_number }}" class="mx-auto mt-3 h-44 w-44 rounded-lg border border-slate-200 bg-white">
                            <p class="mt-3 font-mono text-sm text-blue-800">{{ $customer->meter_number }}</p>
                            @if($activeMeters->first())
                                <a href="{{ route('meters.qr-code.download', $activeMeters->first()) }}" class="mt-4 inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">
                                    <i class="fas fa-download mr-2"></i>Download QR
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const amountInput = document.getElementById('customer_pay_amount');
    const syncAmount = () => {
        if (!amountInput) return;
        const total = [...document.querySelectorAll('.customer-bill-pick:checked')]
            .reduce((sum, box) => sum + Number(box.dataset.balance || 0), 0);
        amountInput.value = total.toFixed(2);
    };
    document.querySelectorAll('.customer-bill-pick').forEach((box) => box.addEventListener('change', syncAmount));

    const months = @json($yearChart);
    const labels = months.map(month => month.label);
    const money = (value) => 'Rs. ' + Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let chartsReady = false;

    const buildCharts = () => {
        if (chartsReady) return;
        const moneyEl = document.getElementById('customerYearMoneyChart');
        const usageEl = document.getElementById('customerYearUsageChart');
        if (!moneyEl || !usageEl || typeof Chart === 'undefined') return;
        chartsReady = true;

        new Chart(moneyEl, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    { label: 'Draft', data: months.map(month => month.draft), backgroundColor: '#F59E0B' },
                    { label: 'Billed', data: months.map(month => month.billed), backgroundColor: '#10B981' },
                    { label: 'Paid (exact)', data: months.map(month => month.paid ?? (month.collected + (month.overpaid || 0))), backgroundColor: '#3B82F6' },
                    { label: 'Overpaid to wallet', data: months.map(month => month.overpaid), backgroundColor: '#8B5CF6' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } },
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { callbacks: { label: (item) => item.dataset.label + ': ' + money(item.parsed.y) } }
                }
            }
        });

        new Chart(usageEl, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        type: 'line',
                        label: 'Units',
                        data: months.map(month => month.units),
                        borderColor: '#0891B2',
                        backgroundColor: 'rgba(8, 145, 178, 0.15)',
                        tension: 0.3,
                        fill: true,
                        yAxisID: 'units'
                    },
                    {
                        label: 'Readings',
                        data: months.map(month => month.readings),
                        backgroundColor: '#6366F1',
                        yAxisID: 'readings'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    units: { type: 'linear', position: 'left', beginAtZero: true, title: { display: true, text: 'Units' } },
                    readings: { type: 'linear', position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, title: { display: true, text: 'Readings' } }
                },
                plugins: { legend: { position: 'top' } }
            }
        });
    };

    window.addEventListener('customer-tool', (event) => {
        if (event.detail === 'trends') {
            setTimeout(buildCharts, 50);
        }
    });

    document.querySelectorAll('#tools button').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (btn.textContent.trim() === 'Trends') {
                setTimeout(buildCharts, 50);
            }
        });
    });

    @if($tool === 'trends')
        setTimeout(buildCharts, 50);
    @endif
});
</script>
@endsection

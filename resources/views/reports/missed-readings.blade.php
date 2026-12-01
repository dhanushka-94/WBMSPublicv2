@extends('layouts.app')

@section('title', 'Missed Readings by Month')

@section('content')
<div class="mx-auto">
    <div class="bg-gradient-to-r from-red-600 to-orange-500 rounded-lg shadow-lg p-6 mb-6">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-3xl font-bold text-white">Missed Readings by Month</h1>
                <p class="text-red-100 mt-1">Active customers with no meter reading in the selected month</p>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <select name="month" class="rounded-md border-gray-300 text-gray-900">
                    @foreach($months as $m)
                        @php $label = \Carbon\Carbon::createFromFormat('Y-m', $m)->format('F Y'); @endphp
                        <option value="{{ $m }}" @selected($m === $month)>
                            {{ $label }}{{ $m === now()->format('Y-m') ? ' (in progress)' : '' }}
                        </option>
                    @endforeach
                </select>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search name, ref, phone..."
                       class="rounded-md border-gray-300 text-gray-900 w-56">
                <button type="submit" class="bg-white text-red-700 px-4 py-2 rounded-lg font-semibold">Show</button>
            </form>
        </div>
    </div>

    @if($isCurrentMonth)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            {{ $monthLabel }} is still in progress. Missed counts will fall as readings are entered.
        </div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-md p-5">
            <p class="text-sm text-gray-500">Customers</p>
            <p class="text-2xl font-bold text-gray-900">{{ number_format($selected['customers']) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-5">
            <p class="text-sm text-gray-500">Read</p>
            <p class="text-2xl font-bold text-green-700">{{ number_format($selected['read']) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-5">
            <p class="text-sm text-gray-500">Missed</p>
            <p class="text-2xl font-bold text-red-700">{{ number_format($totals['missed']) }}</p>
            <p class="text-xs text-gray-500">{{ number_format($selected['rate'], 1) }}% of customers</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-5">
            <p class="text-sm text-gray-500">Missed and owe money</p>
            <p class="text-2xl font-bold text-gray-900">{{ number_format($totals['owing']) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-5">
            <p class="text-sm text-gray-500">Missed, no phone</p>
            <p class="text-2xl font-bold text-gray-900">{{ number_format($totals['no_phone']) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-md p-5">
            <p class="text-sm text-gray-500">Outstanding of missed (LKR)</p>
            <p class="text-2xl font-bold text-red-700">{{ number_format($totals['outstanding'], 2) }}</p>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Every month</h2>
            <p class="text-sm text-gray-500">Click a month to see who was missed in it.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Month</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Customers</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Read</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Missed</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Missed %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($monthly as $row)
                        <tr class="{{ $row['key'] === $month ? 'bg-red-50' : '' }}">
                            <td class="px-6 py-3">
                                <a href="{{ route('reports.missed-readings', ['month' => $row['key']]) }}" class="font-medium text-blue-700 hover:text-blue-900">
                                    {{ $row['label'] }}
                                </a>
                                @if($row['in_progress'])
                                    <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">in progress</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right text-gray-900">{{ number_format($row['customers']) }}</td>
                            <td class="px-6 py-3 text-right text-green-700">{{ number_format($row['read']) }}</td>
                            <td class="px-6 py-3 text-right">
                                <a href="{{ route('reports.missed-readings', ['month' => $row['key']]) }}" class="font-semibold text-red-700">{{ number_format($row['missed']) }}</a>
                            </td>
                            <td class="px-6 py-3 text-right text-gray-900">{{ number_format($row['rate'], 1) }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3 text-xs text-gray-500 border-t border-gray-200">
            Months before readings were recorded show every customer as missed. The database holds no meter readings before 16 November 2026.
        </div>
    </div>

    @if($divisions->isNotEmpty())
        <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Missed by division · {{ $monthLabel }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Division</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Customers</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Read</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Missed</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Missed %</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($divisions as $d)
                            <tr>
                                <td class="px-6 py-3 text-gray-900">{{ $d['name'] }}</td>
                                <td class="px-6 py-3 text-right text-gray-900">{{ number_format($d['total']) }}</td>
                                <td class="px-6 py-3 text-right text-green-700">{{ number_format($d['read']) }}</td>
                                <td class="px-6 py-3 text-right font-semibold text-red-700">{{ number_format($d['missed']) }}</td>
                                <td class="px-6 py-3 text-right text-gray-900">{{ $d['total'] > 0 ? number_format($d['missed'] * 100 / $d['total'], 1) : '0.0' }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <h2 class="text-lg font-semibold text-gray-900">
                Customers missed in {{ $monthLabel }}
                <span class="text-sm font-normal text-gray-500">({{ number_format($matches) }}{{ $search !== '' ? ' matching' : '' }})</span>
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ref No</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Division</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Address</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Meter</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last reading</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Outstanding (LKR)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($rows as $row)
                        <tr>
                            <td class="px-6 py-3 text-sm text-gray-900 whitespace-nowrap">{{ $row['ref'] }}</td>
                            <td class="px-6 py-3">
                                <a href="{{ route('customers.show', $row['id']) }}" class="font-medium text-gray-900 hover:text-blue-700">{{ $row['name'] }}</a>
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ $row['division'] }}</td>
                            <td class="px-6 py-3 text-sm">
                                @if($row['phone'] !== '')
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $row['phone']) }}" class="text-blue-700">{{ $row['phone'] }}</a>
                                @else
                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700">No number</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-sm text-gray-700">{{ $row['address'] }}</td>
                            <td class="px-6 py-3 text-sm text-gray-700 whitespace-nowrap">{{ $row['meter'] }}</td>
                            <td class="px-6 py-3 text-sm text-gray-700 whitespace-nowrap">{{ $row['last_reading'] }}</td>
                            <td class="px-6 py-3 text-right text-sm font-medium whitespace-nowrap {{ $row['outstanding'] > 0 ? 'text-red-700' : 'text-gray-900' }}">
                                {{ number_format($row['outstanding'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-gray-500">
                                @if($search !== '')
                                    No missed customers match "{{ $search }}" in {{ $monthLabel }}.
                                @else
                                    Every active customer has a reading in {{ $monthLabel }}.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4">{{ $rows->links() }}</div>
    </div>
</div>
@endsection

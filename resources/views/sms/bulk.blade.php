@extends('layouts.app')

@section('title', 'Send Custom SMS')

@php
    $field = 'w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm';
    $oldDivisions = collect(old('division_ids', []))->map(fn ($id) => (int) $id)->all();
    $selectedIds = $selectedCustomers->pluck('id')->all();
    $previewMeta = session('preview_meta');
@endphp

@section('content')
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><i class="fas fa-paper-plane mr-2 text-blue-600"></i>Send Custom SMS</h1>
                <p class="mt-1 text-sm text-gray-600">
                    Write one message, pick who should get it, preview with real placeholders, then send.
                    <span class="font-medium text-gray-800">{{ number_format($eligibleCount) }}</span> active customers currently have a mobile number.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('sms.index', ['type' => 'custom']) }}" class="inline-flex items-center gap-2 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-list text-blue-600"></i>Custom SMS log
                </a>
                <a href="{{ route('sms.templates') }}" class="inline-flex items-center gap-2 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-file-alt text-indigo-600"></i>Templates
                </a>
            </div>
        </div>

        @include('sms.partials.flash')

        @if(!$smsEnabled)
            <div class="mb-4 flex items-start gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <i class="fas fa-ban mt-0.5"></i>
                <div>
                    Custom SMS is currently turned off. Turn on SMS in
                    <a href="{{ route('sms.settings') }}" class="font-semibold underline">SMS Settings</a>
                    and keep the Custom SMS template active in
                    <a href="{{ route('sms.templates') }}" class="font-semibold underline">Templates</a>.
                </div>
            </div>
        @endif
        @if(!empty($walletEmpty))
            <div class="mb-4 flex items-start gap-3 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">
                <i class="fas fa-wallet mt-0.5"></i>
                <div>
                    SMS wallet balance is <strong>Rs. 0.00</strong>. Sending is blocked until a Super Admin tops up credit
                    @if(auth()->user()?->isSuperAdmin())
                        in <a href="{{ route('sms.settings') }}" class="font-semibold underline">SMS Settings</a>.
                    @else
                        in SMS Settings.
                    @endif
                </div>
            </div>
        @elseif(isset($walletBalance))
            <div class="mb-4 text-sm text-gray-600">SMS wallet balance: <span class="font-semibold text-gray-900">Rs. {{ number_format($walletBalance, 2) }}</span></div>
        @endif

        @if(session('queued_count'))
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900">
                <span><i class="fas fa-check-circle mr-2"></i>{{ number_format((int) session('queued_count')) }} message(s) queued for delivery.</span>
                <a href="{{ route('sms.index', ['type' => 'custom', 'status' => 'pending']) }}" class="font-semibold underline">Watch pending in SMS Logs</a>
            </div>
        @endif

        {{-- Search is GET so results stay in the URL after Preview/Send redirects --}}
        <form method="GET" action="{{ route('sms.bulk') }}" class="mb-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h2 class="text-sm font-semibold text-gray-900"><i class="fas fa-search mr-2 text-gray-500"></i>Find customers to add</h2>
                <p class="text-xs text-gray-500">Search does not send SMS. Tick people below, then they stay in your selection.</p>
            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                <input name="search" value="{{ request('search') }}" placeholder="Name, account, ref, or mobile" class="{{ $field }} md:col-span-2">
                <select name="filter_division" class="{{ $field }}">
                    <option value="">All divisions</option>
                    @foreach($divisions as $division)
                        <option value="{{ $division->id }}" @selected(request('filter_division') == $division->id)>{{ $division->name }}</option>
                    @endforeach
                </select>
                <select name="filter_status" class="{{ $field }}">
                    <option value="">Any status</option>
                    @foreach(['active', 'suspended', 'inactive', 'disconnected'] as $status)
                        <option value="{{ $status }}" @selected(request('filter_status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                <button class="inline-flex items-center gap-2 rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    <i class="fas fa-search"></i>Search
                </button>
                @if(request()->hasAny(['search', 'filter_division', 'filter_status']))
                    <a href="{{ route('sms.bulk') }}" class="inline-flex items-center gap-2 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Clear</a>
                @endif
            </div>
        </form>

        <form method="POST" action="{{ route('sms.bulk.send') }}" id="customSmsForm" class="space-y-4">
            @csrf
            @foreach(request()->only(['search', 'filter_division', 'filter_status']) as $key => $value)
                @if(filled($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-5">
                {{-- Audience --}}
                <div class="lg:col-span-3 space-y-4">
                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-sm font-semibold text-gray-900"><i class="fas fa-users mr-2 text-blue-600"></i>Who should receive it</h2>
                            <p id="audienceSummary" class="text-xs font-medium text-blue-700"></p>
                        </div>

                        <label class="mt-4 flex items-start gap-3 rounded-lg border border-blue-100 bg-blue-50/60 px-3 py-3 text-sm cursor-pointer">
                            <input type="checkbox" name="send_all" value="1" id="sendAll" @checked(old('send_all'))
                                   data-count="{{ $eligibleCount }}" class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>
                                <span class="font-medium text-gray-900">Entire active customer base with a mobile number</span>
                                <span class="block text-xs text-gray-600 mt-0.5">{{ number_format($eligibleCount) }} people · duplicates and invalid numbers are skipped automatically</span>
                            </span>
                        </label>

                        <div class="mt-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-medium text-gray-800">Divisions</p>
                                <button type="button" id="clearDivisions" class="text-xs text-gray-500 hover:text-gray-800">Clear divisions</button>
                            </div>
                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach($divisions as $division)
                                    <label class="flex items-center justify-between gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm hover:border-blue-300 cursor-pointer">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <input type="checkbox" name="division_ids[]" value="{{ $division->id }}"
                                                   class="division-box rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                                   data-count="{{ (int) $division->eligible_count }}"
                                                   @checked(in_array($division->id, $oldDivisions, true))>
                                            <span class="truncate">{{ $division->name }}</span>
                                        </span>
                                        <span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{{ number_format($division->eligible_count) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-sm font-semibold text-gray-900"><i class="fas fa-user-check mr-2 text-emerald-600"></i>Selected customers</h2>
                            <div class="flex gap-2">
                                <button type="button" id="selectVisible" class="text-xs font-medium text-blue-700 hover:text-blue-900" @disabled($searchResults->isEmpty())>Add all search results</button>
                                <button type="button" id="clearSelected" class="text-xs text-gray-500 hover:text-gray-800">Clear selected</button>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">These stay selected after Preview. Search results below are only for adding more people.</p>

                        <div id="selectedList" class="mt-3 max-h-56 overflow-auto rounded-lg border border-gray-200 divide-y divide-gray-100 {{ $selectedCustomers->isEmpty() ? 'hidden' : '' }}">
                            @foreach($selectedCustomers as $customer)
                                <label class="flex items-center gap-2 px-3 py-2 text-sm bg-emerald-50/40">
                                    <input type="checkbox" name="customer_ids[]" value="{{ $customer->id }}" checked
                                           class="customer-selected rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                           data-valid="{{ filled($customer->phone) ? '1' : '0' }}">
                                    <span class="min-w-0">
                                        <span class="font-medium text-gray-900">{{ $customer->full_name }}</span>
                                        <span class="block text-xs text-gray-600 truncate">{{ $customer->account_number }} · {{ $customer->phone ?: 'No mobile' }} · {{ $customer->division->name ?? 'No division' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p id="selectedEmpty" class="mt-3 rounded-lg border border-dashed border-gray-300 px-3 py-4 text-sm text-gray-500 {{ $selectedCustomers->isEmpty() ? '' : 'hidden' }}">
                            No individual customers selected yet. Search and add them, or use Entire base / Divisions above.
                        </p>

                        @if($searchResults->isNotEmpty())
                            <div class="mt-4">
                                <p class="text-sm font-medium text-gray-800">Search results ({{ $searchResults->count() }}{{ $searchResults->count() >= 50 ? '+, showing first 50' : '' }})</p>
                                <div class="mt-2 max-h-64 overflow-auto rounded-lg border border-gray-200 divide-y divide-gray-100">
                                    @foreach($searchResults as $customer)
                                        @php $already = in_array($customer->id, $selectedIds, true); @endphp
                                        <label class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-gray-50 {{ $already ? 'opacity-50' : '' }}">
                                            <input type="checkbox"
                                                   class="search-box rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                                   value="{{ $customer->id }}"
                                                   data-name="{{ $customer->full_name }}"
                                                   data-account="{{ $customer->account_number }}"
                                                   data-phone="{{ $customer->phone ?: 'No mobile' }}"
                                                   data-division="{{ $customer->division->name ?? 'No division' }}"
                                                   data-valid="{{ filled($customer->phone) ? '1' : '0' }}"
                                                   @checked($already)
                                                   @disabled($already)>
                                            <span class="min-w-0">
                                                <span class="font-medium text-gray-900">{{ $customer->full_name }}</span>
                                                <span class="block text-xs text-gray-600 truncate">{{ $customer->account_number }} · {{ $customer->phone ?: 'No mobile' }} · {{ $customer->division->name ?? 'No division' }} · {{ ucfirst($customer->status) }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @elseif(request()->hasAny(['search', 'filter_division', 'filter_status']))
                            <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-900">No customers matched that search.</p>
                        @endif
                    </div>
                </div>

                {{-- Message --}}
                <div class="lg:col-span-2 space-y-4">
                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                        <h2 class="text-sm font-semibold text-gray-900"><i class="fas fa-comment-dots mr-2 text-indigo-600"></i>Message</h2>
                        <p class="mt-1 text-xs text-gray-500">Placeholders are filled per customer. Bill fields use their latest open bill when they have one.</p>

                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach($placeholders as $key => $label)
                                <button type="button" class="placeholder-chip rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-800 hover:bg-indigo-100"
                                        data-token="{{ '{'.$key.'}' }}" title="{{ $label }}">{{ '{'.$key.'}' }}</button>
                            @endforeach
                        </div>

                        <label class="mt-3 block text-sm font-medium text-gray-700">
                            Text
                            <textarea name="message" id="smsMessage" rows="8" maxlength="{{ $messageMax }}"
                                      class="mt-1 {{ $field }} font-mono text-[13px] leading-relaxed"
                                      required>{{ old('message', $starter) }}</textarea>
                        </label>
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                            <p id="smsCount" class="text-sm text-gray-600"></p>
                            <button type="button" id="resetMessage" class="text-xs text-gray-500 hover:text-gray-800">Reset to template</button>
                        </div>
                    </div>

                    @if(session('preview'))
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 shadow-sm">
                            <h2 class="text-sm font-semibold text-amber-900"><i class="fas fa-eye mr-2"></i>Preview</h2>
                            @if($previewMeta)
                                <p class="mt-1 text-xs text-amber-800">
                                    @if(!empty($previewMeta['preview_name']))
                                        Sample for {{ $previewMeta['preview_name'] }}
                                        ({{ $previewMeta['preview_account'] ?? '—' }} · {{ $previewMeta['preview_phone'] ?? '—' }})
                                    @else
                                        Sample placeholders only
                                    @endif
                                </p>
                            @endif
                            <pre class="mt-3 whitespace-pre-wrap rounded-lg border border-amber-200 bg-white px-3 py-3 text-sm text-gray-900 font-sans">{{ session('preview') }}</pre>
                            @if($previewMeta)
                                <dl class="mt-3 grid grid-cols-2 gap-2 text-xs text-amber-950">
                                    <div class="rounded-lg bg-white/70 px-2.5 py-2"><dt class="text-amber-700">Valid recipients</dt><dd class="text-base font-semibold">{{ number_format($previewMeta['recipients'] ?? 0) }}</dd></div>
                                    <div class="rounded-lg bg-white/70 px-2.5 py-2"><dt class="text-amber-700">Segments each</dt><dd class="text-base font-semibold">{{ number_format($previewMeta['segments'] ?? 0) }}</dd></div>
                                    <div class="rounded-lg bg-white/70 px-2.5 py-2"><dt class="text-amber-700">Est. each</dt><dd class="text-base font-semibold">Rs. {{ number_format($previewMeta['cost_each'] ?? 0, 2) }}</dd></div>
                                    <div class="rounded-lg bg-white/70 px-2.5 py-2"><dt class="text-amber-700">Est. total</dt><dd class="text-base font-semibold">Rs. {{ number_format($previewMeta['cost'] ?? 0, 2) }}</dd></div>
                                </dl>
                                @if(($previewMeta['invalid'] ?? 0) > 0)
                                    <p class="mt-2 text-xs text-amber-800">{{ $previewMeta['invalid'] }} selected without a valid mobile will be skipped.</p>
                                @endif
                            @endif
                        </div>
                    @endif

                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm space-y-3">
                        <p id="sendClientError" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800"></p>

                        <label class="flex items-start gap-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-3 text-sm cursor-pointer">
                            <input type="checkbox" name="confirm_send" value="1" id="confirmSend" @checked(old('confirm_send'))
                                   class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>
                                <span class="font-semibold text-gray-900">I confirm — send this SMS now</span>
                                <span class="block text-xs text-gray-600 mt-0.5">Tick this box, then press <strong>Send SMS</strong>. Preview does not need it.</span>
                            </span>
                        </label>

                        <div class="flex flex-wrap gap-2">
                            <button type="submit" name="preview" value="1" id="previewBtn"
                                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-md border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-800 hover:bg-gray-50 min-w-[8rem]">
                                <i class="fas fa-eye"></i>Preview
                            </button>
                            <button type="submit" id="sendBtn" name="send" value="1" @disabled(! $smsEnabled || !empty($walletEmpty))
                                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-md bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50 min-w-[8rem]">
                                <i class="fas fa-paper-plane"></i>Send SMS
                            </button>
                        </div>
                        <p class="text-xs text-gray-500">One click queues delivery in the background. You will see a green success message when it is accepted.</p>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('customSmsForm');
    const message = document.getElementById('smsMessage');
    const count = document.getElementById('smsCount');
    const audienceSummary = document.getElementById('audienceSummary');
    const sendAll = document.getElementById('sendAll');
    const selectedList = document.getElementById('selectedList');
    const selectedEmpty = document.getElementById('selectedEmpty');
    const cost = {{ json_encode((float) $costPerSegment) }};
    const eligibleAll = {{ (int) $eligibleCount }};
    const starter = @json($starter);
    const messageMax = {{ (int) $messageMax }};
    let submitting = false;

    function segmentInfo(text) {
        const gsm = /^[\n\r\x20-\x7E]*$/.test(text);
        const length = [...text].length;
        const single = gsm ? 160 : 70;
        const multi = gsm ? 153 : 67;
        const segments = length === 0 ? 0 : (length <= single ? 1 : Math.ceil(length / multi));
        return { length, segments, gsm };
    }

    function selectedCustomerCount() {
        return form.querySelectorAll('.customer-selected:checked').length;
    }

    function divisionCount() {
        let total = 0;
        form.querySelectorAll('.division-box:checked').forEach(function (box) {
            total += parseInt(box.dataset.count || '0', 10);
        });
        return total;
    }

    function estimatedRecipients() {
        if (sendAll.checked) return eligibleAll;
        // Divisions + individuals can overlap; this is an upper-bound hint before Preview.
        return divisionCount() + selectedCustomerCount();
    }

    function refreshSelectedVisibility() {
        const has = form.querySelectorAll('.customer-selected').length > 0;
        selectedList.classList.toggle('hidden', !has);
        selectedEmpty.classList.toggle('hidden', has);
    }

    function refresh() {
        const info = segmentInfo(message.value || '');
        const recipients = estimatedRecipients();
        const each = info.segments * cost;
        count.textContent = info.segments + ' segment' + (info.segments === 1 ? '' : 's')
            + ' · ' + info.length + '/' + messageMax + ' characters'
            + (info.gsm ? '' : ' · Unicode')
            + (cost > 0 ? ' · ~Rs. ' + each.toFixed(2) + ' each' : '');

        let audience = '';
        if (sendAll.checked) {
            audience = 'Entire base · up to ' + eligibleAll.toLocaleString() + ' recipients';
        } else if (recipients === 0) {
            audience = 'No audience selected yet';
        } else {
            audience = 'About ' + recipients.toLocaleString() + ' selected (exact after Preview)';
        }
        audienceSummary.textContent = audience;
    }

    function addSelectedFromSearch(box) {
        if (!box.checked || box.disabled) return;
        if (form.querySelector('.customer-selected[value="' + box.value + '"]')) {
            box.checked = true;
            box.disabled = true;
            return;
        }
        const label = document.createElement('label');
        label.className = 'flex items-center gap-2 px-3 py-2 text-sm bg-emerald-50/40';
        label.innerHTML = '<input type="checkbox" name="customer_ids[]" value="' + box.value + '" checked class="customer-selected rounded border-gray-300 text-emerald-600 focus:ring-emerald-500" data-valid="' + (box.dataset.valid || '0') + '">'
            + '<span class="min-w-0"><span class="font-medium text-gray-900"></span><span class="block text-xs text-gray-600 truncate"></span></span>';
        label.querySelector('.font-medium').textContent = box.dataset.name || '';
        label.querySelector('.truncate').textContent = [box.dataset.account, box.dataset.phone, box.dataset.division].join(' · ');
        selectedList.appendChild(label);
        box.disabled = true;
        refreshSelectedVisibility();
        refresh();
    }

    form.querySelectorAll('.search-box').forEach(function (box) {
        box.addEventListener('change', function () { addSelectedFromSearch(box); });
    });

    document.getElementById('selectVisible')?.addEventListener('click', function () {
        form.querySelectorAll('.search-box:not(:disabled)').forEach(function (box) {
            box.checked = true;
            addSelectedFromSearch(box);
        });
    });

    document.getElementById('clearSelected')?.addEventListener('click', function () {
        selectedList.innerHTML = '';
        form.querySelectorAll('.search-box').forEach(function (box) {
            box.disabled = false;
            box.checked = false;
        });
        refreshSelectedVisibility();
        refresh();
    });

    document.getElementById('clearDivisions')?.addEventListener('click', function () {
        form.querySelectorAll('.division-box').forEach(function (box) { box.checked = false; });
        refresh();
    });

    document.querySelectorAll('.placeholder-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            const token = chip.dataset.token;
            const start = message.selectionStart ?? message.value.length;
            const end = message.selectionEnd ?? message.value.length;
            message.value = message.value.slice(0, start) + token + message.value.slice(end);
            message.focus();
            const pos = start + token.length;
            message.setSelectionRange(pos, pos);
            refresh();
        });
    });

    document.getElementById('resetMessage')?.addEventListener('click', function () {
        message.value = starter;
        refresh();
    });

    sendAll.addEventListener('change', function () {
        const lock = sendAll.checked;
        form.querySelectorAll('.division-box, .customer-selected, .search-box').forEach(function (box) {
            if (box.classList.contains('search-box') && box.disabled && !lock) return;
            if (lock) {
                box.dataset.wasDisabled = box.disabled ? '1' : '0';
                box.disabled = true;
            } else if (box.dataset.wasDisabled !== '1') {
                box.disabled = false;
            }
        });
        refresh();
    });

    form.addEventListener('change', refresh);
    message.addEventListener('input', refresh);

    const clientError = document.getElementById('sendClientError');
    function showClientError(text) {
        clientError.textContent = text;
        clientError.classList.remove('hidden');
        clientError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    function clearClientError() {
        clientError.textContent = '';
        clientError.classList.add('hidden');
    }

    function divisionBoxesChecked() {
        return form.querySelectorAll('.division-box:checked').length;
    }

    form.addEventListener('submit', function (event) {
        if (submitting) {
            event.preventDefault();
            return;
        }
        clearClientError();

        const submitter = event.submitter;
        const isPreview = !!(submitter && submitter.name === 'preview');

        if (!isPreview) {
            if (!document.getElementById('confirmSend').checked) {
                event.preventDefault();
                showClientError('Tick “I confirm — send this SMS now”, then press Send SMS again.');
                document.getElementById('confirmSend').focus();
                return;
            }
            if (!sendAll.checked && divisionBoxesChecked() === 0 && selectedCustomerCount() === 0) {
                event.preventDefault();
                showClientError('Choose Entire base, at least one division, or individual customers before sending.');
                return;
            }
        } else if (!sendAll.checked && divisionBoxesChecked() === 0 && selectedCustomerCount() === 0 && (message.value || '').trim() === '') {
            event.preventDefault();
            showClientError('Write a message and choose an audience before preview.');
            return;
        }

        // Mark in-flight after the browser has accepted the submit (do not disable the clicked button
        // inside this handler — that can cancel the POST in some browsers).
        submitting = true;
        const label = isPreview ? 'Previewing…' : 'Sending…';
        const active = submitter || document.getElementById('sendBtn');
        window.setTimeout(function () {
            document.getElementById('previewBtn').disabled = true;
            document.getElementById('sendBtn').disabled = true;
            if (active) active.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + label;
        }, 0);
    });

    if (sendAll.checked) sendAll.dispatchEvent(new Event('change'));
    refreshSelectedVisibility();
    refresh();
});
</script>
@endsection

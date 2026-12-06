{{-- Compact open + bilingual PDF actions for a payment receipt. --}}
@php
    $compact = $compact ?? false;
    $showOpen = $showOpen ?? true;
@endphp
<div class="inline-flex flex-wrap items-center gap-1.5 {{ $compact ? 'justify-end' : '' }}">
    @if($showOpen)
        <a href="{{ route('payments.receipt', $payment) }}" target="_blank" class="rounded bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-200">Open</a>
    @endif
    <a href="{{ route('payments.pdf', $payment) }}" class="rounded bg-teal-50 px-2 py-1 text-xs font-semibold text-teal-800 hover:bg-teal-100" title="Download English + Tamil receipt PDF">PDF</a>
</div>

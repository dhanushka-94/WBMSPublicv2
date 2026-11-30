{{--
    Status of one SMS plus the button to send or resend it. Shared by the Payments, Bills, Readings,
    Customer and Overdue pages so the wording and behaviour are the same everywhere.

    Needs:
      $sms        the newest SmsNotification of this kind, or null when none was ever created
      $customer   the customer it goes to (null hides the button)
      $action     URL the form posts to
    Optional:
      $type       sent as the "type" field (bill SMS routes)
      $noneText   status text when nothing was ever sent (default "Not sent")
      $sendLabel  button text when nothing was ever sent (default "Send SMS")
      $canSend    false hides the button and the Add number link (default true)
--}}
@php
    $status = $sms?->status;
    $usable = $customer ? $customer->hasSmsPhone() : false;
    $canSend = $canSend ?? true;
    $noneText = $noneText ?? 'Not sent';
    $sendLabel = $sendLabel ?? 'Send SMS';
    $buttonText = $status === 'sent' ? 'Send again' : ($status === 'failed' ? 'Resend' : $sendLabel);
@endphp
<div class="text-xs">
    @if($status === 'sent')
        <div class="font-medium text-green-700"><i class="fas fa-check-circle mr-1"></i>Sent</div>
        <div class="text-gray-500">{{ $sms->phone_number }}@if($sms->sent_at) &middot; {{ $sms->sent_at->timezone(config('app.timezone'))->format('d M, h:i A') }}@endif</div>
    @elseif($status === 'failed')
        <div class="font-medium text-red-700"><i class="fas fa-times-circle mr-1"></i>Failed</div>
        <div class="max-w-[12rem] truncate text-gray-500" title="{{ $sms->failure_reason }}">{{ $sms->failure_reason }}</div>
    @elseif($status === 'pending')
        <div class="font-medium text-amber-700"><i class="fas fa-clock mr-1"></i>Waiting to send</div>
    @else
        <div class="font-medium text-gray-500">{{ $noneText }}</div>
    @endif

    @if($canSend && $customer)
        @if(!$usable && $status !== 'sent')
            <div class="mt-0.5 text-amber-700"><i class="fas fa-phone-slash mr-1"></i>No valid mobile number</div>
            @if(auth()->user()->canSendBillSms())
                <a href="{{ route('customers.edit', $customer) }}" class="text-blue-700 hover:text-blue-900">Add number</a>
            @endif
        @elseif($usable && $status !== 'pending')
            <form method="POST" action="{{ $action }}" class="mt-1"
                  @if($status === 'sent') onsubmit="return confirm('This SMS was already delivered. Send it again? It is charged again.')" @endif>
                @csrf
                @isset($type)<input type="hidden" name="type" value="{{ $type }}">@endisset
                @if($status === 'sent')<input type="hidden" name="again" value="1">@endif
                <button type="submit" class="whitespace-nowrap rounded bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-200">
                    <i class="fas fa-sms mr-1"></i>{{ $buttonText }}
                </button>
            </form>
        @endif
    @endif
</div>

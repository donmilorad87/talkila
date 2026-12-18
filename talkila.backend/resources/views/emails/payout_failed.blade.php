@component('mail::message')

{{ __('Your payout of :amount € could not be sent. The amount is back on your available balance; check your payout destination and request the payout again.', ['amount' => $amount]) }}

<div class="mt-10 mb-10">
@component('mail::button', ['url' => $payoutUrl, 'color' => 'talkila'])
{{ __('Open payouts') }}
@endcomponent
</div>

@endcomponent

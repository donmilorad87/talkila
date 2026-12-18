@component('mail::message')

{{ __('Your payout destination was changed to :destination. For your security, payouts are possible again from :date.', ['destination' => $destination, 'date' => $holdUntil]) }}

{{ __('If you did not make this change, change your password and contact us right away.') }}

<div class="mt-10 mb-10">
@component('mail::button', ['url' => $payoutUrl, 'color' => 'talkila'])
{{ __('Open payouts') }}
@endcomponent
</div>

@endcomponent

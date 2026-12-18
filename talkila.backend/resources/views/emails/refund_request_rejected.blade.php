@component('mail::message')

{{ __('Your refund request for ":talk" was reviewed and rejected.', ['talk' => $talkName]) }}

**{{ __('Reason') }}:** {{ $note }}

<div class="mt-10 mb-10">
@component('mail::button', ['url' => $bookingUrl, 'color' => 'talkila'])
{{ __('TALK_OPEN') }}
@endcomponent
</div>

@endcomponent

@component('mail::message')
    {!! __('YOU_HAVE_BLOCKED_DESCRIPTION', [
       'username'     => e($username),
       'block_reason' => e($block_reason)
    ])!!}
    {{ config('app.name') }}
@endcomponent

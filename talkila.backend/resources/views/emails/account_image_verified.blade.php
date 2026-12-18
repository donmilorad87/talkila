@component('mail::message')
    {!! __('YOUR_IMAGE_VERIFIED', [
       'username' => e($username)
    ])!!}
    {{ config('app.name') }}
@endcomponent

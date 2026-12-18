@component('mail::message')
    {!! __('APP_LEFT_REVIEW', [
       'username' => e($username),
       'created'  => $created,
       'rating'   => $rating,
       'comment'  => e($comment),
    ])!!}
    {{ config('app.name') }}
@endcomponent

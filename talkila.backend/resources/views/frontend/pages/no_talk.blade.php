@extends('frontend.layouts.frontendlayout')

{{-- /talk/incall without a talk right now (HomeController::video_conference): only this message, no call interface. --}}
@section('content')
    <section class="no-found-heading fdc" aria-live="polite">
        <img src="{{ asset('frontend/assets/img/no-booking-found.png') }}" alt="" />
        <h1 class="h5">{{ $message }}</h1>
        @if ($next)
            <p>{{ $next }}</p>
        @endif
        <a href="{{ route('booking') }}">{{ __('BOOKINGS') }}</a>
    </section>
@endsection

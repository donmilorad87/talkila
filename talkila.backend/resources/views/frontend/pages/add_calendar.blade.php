{{-- Fallback for a direct visit to the link; on the site the same choice opens as the calendar_popup. --}}
@extends('frontend.layouts.frontendlayout')
@section('content')
    <main class="p16mob grid-x container h-100">
        <section class="add-calendar cell large-6 large-offset-3 pb16" aria-labelledby="add-calendar-title">
            <h1 id="add-calendar-title" class="loginTitle">{{ __('CHOOSE_CALENDAR_HEADLINE') }}</h1>
            <p class="text-heading-already">{{ __('CHOOSE_CALENDAR_TEXT') }}</p>

            @if (session('alert-danger'))
                <p class="messageForEmail cblack fw600 mb16" role="alert">{{ session('alert-danger') }}</p>
            @endif

            @include('frontend.partials.components.calendar_providers', ['from' => $from])

            <a href="{{ $from === 'addCalendarFromHome' ? route('home') : route('settings_profile') }}">{{ __('BACK') }}</a>
        </section>
    </main>
@endsection

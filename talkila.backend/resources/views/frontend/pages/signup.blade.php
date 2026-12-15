@extends('frontend.layouts.frontendlayout')
@section('content')
    <div class="p16mob grid-x container h-100">
        @if (config('services.google.recaptcha_sitekey'))
            <input type="hidden" name="reCapatchaInputero" id="reCapatchaInputero" value="{{config('services.google.recaptcha_sitekey') ? true : false}}">
            {{-- Defined before api.js loads: reCAPTCHA v3 calls it with the token once the bound button is clicked. --}}
            <script>
                window.onSignupCaptcha = function (token) {
                    window.handleSubmitto(null, token);
                    grecaptcha.reset();
                };
            </script>
            <script src="https://www.google.com/recaptcha/api.js"></script>
        @endif
        @include('frontend.partials.pages.signup.left-container')
        @include('frontend.partials.pages.signup.right-container')
    </div>

@endsection

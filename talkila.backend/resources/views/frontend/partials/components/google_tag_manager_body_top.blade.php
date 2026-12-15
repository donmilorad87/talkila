@php($cookieConsent = json_decode($_COOKIE['allow_cookies'] ?? '', true))
@if (!empty($cookieConsent['googleTagManager']))
    @include('frontend.partials.components.google_tag_manager')
@endif

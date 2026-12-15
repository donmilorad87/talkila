{{-- Google / Outlook / Yahoo choice. $from = addCalendarFromHome | addCalendarFromSettings (page to return to). --}}
@php($connectedCalendars = auth()->user()?->calendarAccounts->pluck('calendar_provider')->map(fn ($provider) => (int) $provider)->all() ?? [])
<a class="btn redbutton df jcc aic w-100 mb16" href="{{ route('add_jtc_calendar', ['from' => $from, 'provider' => 'google']) }}">
    <p class="df aic jcc m0">@include('frontend.partials.svg.icons.google-white')<span class="buttonText">Google Calendar</span>@includeWhen(in_array(\App\Models\CalendarAccount::GOOGLE, $connectedCalendars, true), 'frontend.partials.components.calendar_connected')</p>
</a>

@if (config('services.microsoft.client_id'))
    <a class="btn btn--microsoft df jcc aic w-100 mb16" href="{{ route('add_jtc_calendar', ['from' => $from, 'provider' => 'outlook']) }}">
        <p class="df aic jcc m0">@include('frontend.partials.svg.icons.microsoft-white')<span class="buttonText">Outlook Calendar</span>@includeWhen(in_array(\App\Models\CalendarAccount::OUTLOOK, $connectedCalendars, true), 'frontend.partials.components.calendar_connected')</p>
    </a>
@endif

<form class="mt16" method="POST" action="{{ route('add_yahoo_calendar') }}" aria-label="Yahoo Calendar">
    @csrf
    <input type="hidden" name="from" value="{{ $from }}">
    <h2 class="add-calendar__subtitle fw600 mb16">Yahoo Calendar @includeWhen(in_array(\App\Models\CalendarAccount::YAHOO, $connectedCalendars, true), 'frontend.partials.components.calendar_connected')</h2>
    <p class="mb16">
        {{ __('YAHOO_CALENDAR_TEXT') }}
        <a href="https://login.yahoo.com/myaccount/security/app-password" target="_blank" rel="noopener noreferrer">{{ __('YAHOO_CALENDAR_APP_PASSWORD_LINK') }}</a>
    </p>
    <div class="group">
        <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" aria-label="{{ __('EMAIL') }}" placeholder="{{ __('EMAIL') }}" required>
        <span class="bar"></span>
    </div>
    <div class="group">
        <input type="password" name="app_password" autocomplete="off" aria-label="{{ __('YAHOO_CALENDAR_APP_PASSWORD') }}" placeholder="{{ __('YAHOO_CALENDAR_APP_PASSWORD') }}" required>
        <span class="bar"></span>
    </div>
    <button type="submit" class="btn btn--yahoo w-100 mb16">
        <p class="df aic jcc m0">@include('frontend.partials.svg.icons.yahoo-white')<span class="buttonText">{{ __('YAHOO_CALENDAR_CONNECT') }}</span></p>
    </button>
</form>

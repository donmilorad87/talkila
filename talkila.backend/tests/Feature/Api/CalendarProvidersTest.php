<?php

namespace Tests\Feature\Api;

use App\Http\Controllers\Api\V1\Admin\CalendarController;
use App\Models\Calendar;
use App\Models\CalendarAccount;
use App\Models\Event;
use App\Models\User;
use App\Services\YahooCalendar;
use Database\Seeders\CountriesTableSeeder;
use Database\Seeders\RolesTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Connecting Google, Outlook (Microsoft Graph) and Yahoo (CalDAV + app password) calendars. All three go through the
 * same CalendarController logic; the provider services translate their APIs into the shape the Google code expects.
 */
class CalendarProvidersTest extends TestCase
{
    use RefreshDatabase;

    private const APP_PASSWORD = 'abcd efgh ijkl mnop';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesTableSeeder::class, CountriesTableSeeder::class]);
        $this->user = User::forceCreate([
            'name' => 'Pat', 'username' => 'pat', 'email' => 'pat@example.com', 'password' => bcrypt('secret-password'),
            'verified' => 1, 'approved' => 1, 'timezone' => 60,
        ]);
        DB::table('role_user')->insert(['user_id' => $this->user->id, 'role_id' => DB::table('roles')->where('title', 'Student')->value('id')]);
        config(['services.microsoft.client_id' => 'ms-id', 'services.microsoft.client_secret' => 'ms-secret']);
    }

    private function fakeOutlook(array $extra = []): void
    {
        Http::fake($extra + [
            'login.microsoftonline.com/*' => Http::response(['access_token' => str_repeat('a', 1200), 'refresh_token' => str_repeat('r', 600), 'expires_in' => 3600]),
            'graph.microsoft.com/v1.0/me' => Http::response(['mail' => null, 'userPrincipalName' => 'pat@outlook.com']),
            'graph.microsoft.com/v1.0/me/calendars*' => fn ($request) => $request->method() === 'POST'
                ? Http::response(['id' => 'cal-talkila', 'name' => 'Talkila Bookings'], 201)
                : Http::response(['value' => [
                    ['id' => 'cal-default', 'name' => 'Calendar', 'hexColor' => '#0078d4', 'isDefaultCalendar' => true],
                    ['id' => 'cal-birthdays', 'name' => 'Birthdays', 'hexColor' => '', 'isDefaultCalendar' => false],
                ]]),
        ]);
    }

    /** PROPFIND lists the calendars, REPORT returns $report (the events). */
    private function fakeYahoo(int $status = 207, string $report = ''): void
    {
        $calendars = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <D:multistatus xmlns:D="DAV:" xmlns:C="urn:ietf:params:xml:ns:caldav" xmlns:A="http://apple.com/ns/ical/">
          <D:response><D:href>/dav/pat%40yahoo.com/Calendar/</D:href>
            <D:propstat><D:prop><D:resourcetype><D:collection/></D:resourcetype></D:prop></D:propstat></D:response>
          <D:response><D:href>/dav/pat%40yahoo.com/Calendar/Pat/</D:href>
            <D:propstat><D:prop><D:displayname>Pat</D:displayname><A:calendar-color>#7B0099FF</A:calendar-color>
              <D:resourcetype><D:collection/><C:calendar/></D:resourcetype>
              <C:supported-calendar-component-set><C:comp name="VEVENT"/></C:supported-calendar-component-set></D:prop></D:propstat></D:response>
          <D:response><D:href>/dav/pat%40yahoo.com/Calendar/Tasks/</D:href>
            <D:propstat><D:prop><D:displayname>Tasks</D:displayname>
              <D:resourcetype><D:collection/><C:calendar/></D:resourcetype>
              <C:supported-calendar-component-set><C:comp name="VTODO"/></C:supported-calendar-component-set></D:prop></D:propstat></D:response>
        </D:multistatus>
        XML;

        Http::fake(['caldav.calendar.yahoo.com/*' => fn ($request) => Http::response($status !== 207 ? '' : ($request->method() === 'REPORT' ? $report : $calendars), $status)]);
    }

    private function connect(array $input)
    {
        return $this->actingAs($this->user, 'api')->postJson('/v1/connect-calendar', $input);
    }

    public function test_outlook_calendar_connects_like_google_and_keeps_its_long_tokens(): void
    {
        $this->fakeOutlook();

        $this->connect(['code' => 'ms-code', 'provider' => 'outlook'])->assertOk()->assertJsonPath('data.type', CalendarAccount::OUTLOOK);

        $account = CalendarAccount::firstOrFail();
        $this->assertSame([CalendarAccount::OUTLOOK, 'pat@outlook.com', 1200, 600, 1], [
            (int) $account->calendar_provider, $account->email, strlen($account->access_token), strlen($account->refresh_token), (int) $account->is_primary,
        ]);
        $this->assertSame(['Birthdays' => 0, 'Calendar' => 1, 'Talkila Bookings' => 1], Calendar::orderBy('name')->pluck('state', 'name')->map(fn ($state) => (int) $state)->all());
        Http::assertSent(fn ($request) => str_contains($request->url(), 'login.microsoftonline.com/consumers/oauth2/v2.0/token') && $request['code'] === 'ms-code' && $request['client_secret'] === 'ms-secret');
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'googleapis.com'));
    }

    public function test_outlook_events_are_stored_in_utc_with_all_day_and_cancelled_ones(): void
    {
        $this->fakeOutlook(['graph.microsoft.com/v1.0/me/calendars/cal-default/calendarView*' => Http::response(['value' => [
            ['id' => 'ev-1', 'subject' => 'Dentist', 'isAllDay' => false, 'isCancelled' => false, 'start' => ['dateTime' => '2026-12-14T09:00:00.0000000', 'timeZone' => 'UTC'], 'end' => ['dateTime' => '2026-12-14T10:00:00.0000000', 'timeZone' => 'UTC']],
            ['id' => 'ev-2', 'subject' => 'Holiday', 'isAllDay' => true, 'isCancelled' => false, 'start' => ['dateTime' => '2026-12-15T00:00:00.0000000', 'timeZone' => 'UTC'], 'end' => ['dateTime' => '2026-12-16T00:00:00.0000000', 'timeZone' => 'UTC']],
            ['id' => 'ev-3', 'subject' => null, 'isAllDay' => false, 'isCancelled' => true, 'start' => ['dateTime' => '2026-12-17T09:00:00.0000000', 'timeZone' => 'UTC'], 'end' => ['dateTime' => '2026-12-17T10:00:00.0000000', 'timeZone' => 'UTC']],
        ]])]);
        $this->connect(['code' => 'ms-code', 'provider' => 'outlook'])->assertOk();
        $calendar = Calendar::where('calendar_id', 'cal-default')->firstOrFail();

        (new CalendarController())->events(request(), $this->user->fresh(), $calendar);

        $events = Event::orderBy('event_id')->get()->keyBy('event_id');
        $this->assertSame(['Dentist', '2026-12-14 09:00:00', '2026-12-14 10:00:00', 0, 'confirmed'], [
            $events['ev-1']->name, (string) $events['ev-1']->start_time, (string) $events['ev-1']->end_time, (int) $events['ev-1']->is_whole_day, $events['ev-1']->status,
        ]);
        $this->assertSame([1, 'No title', 'cancelled'], [(int) $events['ev-2']->is_whole_day, $events['ev-3']->name, $events['ev-3']->status]);
        $this->assertSame(3, $calendar->events()->count());
        Http::assertSent(fn ($request) => str_contains($request->url(), 'calendarView') && $request->hasHeader('Prefer', 'outlook.timezone="UTC"'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'googleapis.com'));
    }

    public function test_expired_outlook_token_is_refreshed_with_microsoft_not_google(): void
    {
        $this->fakeOutlook(['graph.microsoft.com/v1.0/me/calendars/cal-default/calendarView*' => Http::response(['value' => []])]);
        $this->connect(['code' => 'ms-code', 'provider' => 'outlook'])->assertOk();
        CalendarAccount::query()->update(['expires_at' => now()->subHour()]);

        (new CalendarController())->events(request(), $this->user->fresh(), Calendar::where('calendar_id', 'cal-default')->firstOrFail());

        Http::assertSent(fn ($request) => str_contains($request->url(), 'login.microsoftonline.com') && $request['grant_type'] === 'refresh_token');
        $this->assertTrue(CalendarAccount::firstOrFail()->expires_at > now());
    }

    public function test_yahoo_calendar_connects_with_an_app_password_that_is_stored_encrypted(): void
    {
        $this->fakeYahoo();

        $this->connect(['provider' => 'yahoo', 'email' => 'pat@yahoo.com', 'app_password' => self::APP_PASSWORD])->assertOk()->assertJsonPath('data.type', CalendarAccount::YAHOO);

        $account = CalendarAccount::firstOrFail();
        $this->assertSame([CalendarAccount::YAHOO, 'pat@yahoo.com', null], [(int) $account->calendar_provider, $account->email, $account->expires_at]);
        $this->assertStringNotContainsString(self::APP_PASSWORD, $account->access_token);
        $this->assertSame(['/dav/pat%40yahoo.com/Calendar/Pat/' => 'Pat'], Calendar::pluck('name', 'calendar_id')->all()); // tasks list and the home collection are not calendars
        Http::assertSent(fn ($request) => $request->method() === 'PROPFIND'
            && $request->url() === 'https://caldav.calendar.yahoo.com/dav/pat%40yahoo.com/Calendar/'
            && $request->hasHeader('Authorization', 'Basic ' . base64_encode('pat@yahoo.com:' . self::APP_PASSWORD)));
    }

    public function test_yahoo_calendar_folder_is_asked_from_the_server_for_accounts_with_a_non_yahoo_address(): void
    {
        $href = fn (string $property, string $path) => Http::response('<D:multistatus xmlns:D="DAV:" xmlns:C="urn:ietf:params:xml:ns:caldav"><D:response><D:href>/x/</D:href>'
            . "<D:propstat><D:prop><{$property}><D:href>{$path}</D:href></{$property}></D:prop></D:propstat></D:response></D:multistatus>", 207);
        Http::fake([
            'caldav.calendar.yahoo.com/principals/'          => $href('D:current-user-principal', '/principals/users/pat99/'),
            'caldav.calendar.yahoo.com/principals/users/*'   => $href('C:calendar-home-set', 'https://caldav.calendar.yahoo.com/dav/pat99/Calendar/'),
            'caldav.calendar.yahoo.com/dav/pat99/Calendar/'  => Http::response('<D:multistatus xmlns:D="DAV:" xmlns:C="urn:ietf:params:xml:ns:caldav"><D:response><D:href>/dav/pat99/Calendar/Main/</D:href>'
                . '<D:propstat><D:prop><D:displayname>Main</D:displayname><D:resourcetype><D:collection/><C:calendar/></D:resourcetype></D:prop></D:propstat></D:response></D:multistatus>', 207),
            '*' => Http::response('', 404),
        ]);

        $this->connect(['provider' => 'yahoo', 'email' => 'pat@gmail.com', 'app_password' => self::APP_PASSWORD])->assertOk();

        $this->assertSame(['/dav/pat99/Calendar/Main/' => 'Main'], Calendar::pluck('name', 'calendar_id')->all());
    }

    public function test_yahoo_with_a_wrong_app_password_is_refused_and_nothing_is_saved(): void
    {
        $this->fakeYahoo(401);

        $this->connect(['provider' => 'yahoo', 'email' => 'pat@yahoo.com', 'app_password' => 'wrong'])->assertStatus(400);

        $this->assertSame(0, CalendarAccount::count());
    }

    public function test_yahoo_needs_an_email_and_an_app_password(): void
    {
        Http::fake();

        $this->connect(['provider' => 'yahoo', 'email' => 'not-an-email'])->assertStatus(400);

        Http::assertNothingSent();
    }

    public function test_yahoo_events_are_read_over_caldav(): void
    {
        $ics  = "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:yh-1\r\nSUMMARY:Lunch\\, with Sam\r\nDTSTART;TZID=Europe/Belgrade:20261214T120000\r\nDTEND;TZID=Europe/Belgrade:20261214T130000\r\n"
            . "BEGIN:VALARM\r\nUID:alarm\r\nEND:VALARM\r\nEND:VEVENT\r\nEND:VCALENDAR";
        $this->fakeYahoo(207, '<D:multistatus xmlns:D="DAV:" xmlns:C="urn:ietf:params:xml:ns:caldav"><D:response><D:href>/x.ics</D:href><D:propstat><D:prop>'
            . '<C:calendar-data>' . htmlspecialchars($ics, ENT_XML1) . '</C:calendar-data></D:prop></D:propstat></D:response></D:multistatus>');
        $this->connect(['provider' => 'yahoo', 'email' => 'pat@yahoo.com', 'app_password' => self::APP_PASSWORD])->assertOk();

        (new CalendarController())->events(request(), $this->user->fresh(), Calendar::firstOrFail());

        $event = Event::firstOrFail();
        $this->assertSame(['yh-1', 'Lunch, with Sam', '2026-12-14 11:00:00', '2026-12-14 12:00:00'], [$event->event_id, $event->name, (string) $event->start_time, (string) $event->end_time]);
        Http::assertSent(fn ($request) => $request->method() === 'REPORT' && $request->url() === 'https://caldav.calendar.yahoo.com/dav/pat%40yahoo.com/Calendar/Pat/');
    }

    public function test_ics_parser_handles_utc_all_day_cancelled_recurring_and_folded_lines(): void
    {
        $ics = "BEGIN:VCALENDAR\r\n"
            . "BEGIN:VEVENT\r\nUID:a\r\nSUMMARY:Very long\r\n  title\r\nDTSTART:20261214T090000Z\r\nDTEND:20261214T100000Z\r\nEND:VEVENT\r\n"
            . "BEGIN:VEVENT\r\nUID:b\r\nDTSTART;VALUE=DATE:20261215\r\nSTATUS:CANCELLED\r\nEND:VEVENT\r\n"
            . "BEGIN:VEVENT\r\nUID:c\r\nRECURRENCE-ID:20261216T090000Z\r\nDTSTART:20261216T090000Z\r\nDTEND:20261216T093000Z\r\nEND:VEVENT\r\n"
            . "END:VCALENDAR";

        $events = YahooCalendar::parseEvents($ics);

        $this->assertSame(['id' => 'a', 'status' => 'confirmed', 'summary' => 'Very long title', 'start' => ['dateTime' => '2026-12-14T09:00:00Z', 'timeZone' => 'UTC'], 'end' => ['dateTime' => '2026-12-14T10:00:00Z', 'timeZone' => 'UTC']], $events[0]);
        $this->assertSame(['cancelled', ['date' => '2026-12-15', 'timeZone' => 'UTC'], ['date' => '2026-12-16', 'timeZone' => 'UTC']], [$events[1]['status'], $events[1]['start'], $events[1]['end']]);
        $this->assertSame('c_20261216T090000Z', $events[2]['id']);
    }

    public function test_same_email_on_two_providers_gives_two_separate_accounts(): void
    {
        $this->fakeOutlook(['graph.microsoft.com/v1.0/me' => Http::response(['mail' => 'pat@gmail.com'])]);
        CalendarAccount::create(['user_id' => $this->user->id, 'email' => 'pat@gmail.com', 'calendar_provider' => CalendarAccount::GOOGLE, 'access_token' => 'google-token', 'is_primary' => true]);

        $this->connect(['code' => 'ms-code', 'provider' => 'outlook'])->assertOk();

        $this->assertSame([CalendarAccount::GOOGLE => 'google-token', CalendarAccount::OUTLOOK => str_repeat('a', 1200)], CalendarAccount::orderBy('calendar_provider')->pluck('access_token', 'calendar_provider')->all());
    }

    public function test_google_calendar_still_connects_without_a_provider_parameter(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'g-access', 'refresh_token' => 'g-refresh', 'expires_in' => 3600]),
            'www.googleapis.com/oauth2/v1/userinfo*' => Http::response(['email' => 'pat@gmail.com']),
            'www.googleapis.com/calendar/v3/users/me/calendarList' => Http::response(['items' => [['id' => 'pat@gmail.com', 'summary' => 'pat@gmail.com', 'timeZone' => 'Europe/Belgrade', 'backgroundColor' => '#123456']]]),
            'www.googleapis.com/calendar/v3/calendars' => Http::response(['id' => 'talkila-id', 'summary' => 'Talkila Bookings', 'timeZone' => 'Europe/Belgrade']),
        ]);

        $this->connect(['code' => 'g-code'])->assertOk()->assertJsonPath('data.type', CalendarAccount::GOOGLE);

        $this->assertEqualsCanonicalizing(['Talkila Bookings', 'pat@gmail.com'], Calendar::pluck('name')->all());
    }

    public function test_unknown_provider_is_refused(): void
    {
        Http::fake();

        $this->connect(['code' => 'x', 'provider' => 'icloud'])->assertStatus(400);

        Http::assertNothingSent();
    }

    public function test_deactivating_a_user_does_not_send_outlook_or_yahoo_credentials_to_google(): void
    {
        Http::fake();
        CalendarAccount::create(['user_id' => $this->user->id, 'email' => 'pat@outlook.com', 'calendar_provider' => CalendarAccount::OUTLOOK, 'access_token' => 'outlook-token']);
        CalendarAccount::create(['user_id' => $this->user->id, 'email' => 'pat@gmail.com', 'calendar_provider' => CalendarAccount::GOOGLE, 'access_token' => 'google-token']);

        $this->user->fresh()->deactivate();

        Http::assertSent(fn ($request) => str_contains($request->url(), 'oauth2.googleapis.com/revoke') && $request['token'] === 'google-token');
        Http::assertNotSent(fn ($request) => ($request['token'] ?? null) === 'outlook-token');
        $this->assertSame(0, CalendarAccount::count());
    }

    // --- Web: the "add calendar" link shows a provider choice instead of going straight to Google. ---

    public function test_add_calendar_link_offers_google_outlook_and_yahoo(): void
    {
        $this->actingAs($this->user)->get('/jtc/add/calendar/addCalendarFromHome')
            ->assertOk()
            ->assertSee(route('add_jtc_calendar', ['from' => 'addCalendarFromHome', 'provider' => 'google']), false)
            ->assertSee(route('add_jtc_calendar', ['from' => 'addCalendarFromHome', 'provider' => 'outlook']), false)
            ->assertSee(route('add_yahoo_calendar'), false);
    }

    public function test_connected_providers_get_a_check_mark(): void
    {
        $this->actingAs($this->user)->get('/jtc/add/calendar/addCalendarFromHome')->assertDontSee('add-calendar__connected');
        CalendarAccount::create(['user_id' => $this->user->id, 'email' => 'pat@outlook.com', 'calendar_provider' => CalendarAccount::OUTLOOK, 'access_token' => 'outlook-token']);

        $html = $this->actingAs($this->user->fresh())->get('/jtc/add/calendar/addCalendarFromHome')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'add-calendar__connected'));
        $this->assertMatchesRegularExpression('/Outlook Calendar<\/span>\s*(\{\{--.*?--\}\})?\s*<span class="add-calendar__connected"/s', $html);
    }

    public function test_choosing_a_provider_redirects_to_its_consent_screen(): void
    {
        $google = $this->actingAs($this->user)->get('/jtc/add/calendar/addCalendarFromHome?provider=google');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $google->headers->get('Location'));

        $outlook = $this->actingAs($this->user)->get('/jtc/add/calendar/addCalendarFromHome?provider=outlook');
        $this->assertStringStartsWith('https://login.microsoftonline.com/consumers/oauth2/v2.0/authorize?', $outlook->headers->get('Location'));
        $this->assertStringContainsString('state=' . session('calendar_oauth_state'), $outlook->headers->get('Location'));
        $this->assertStringContainsString('Calendars.ReadWrite', urldecode($outlook->headers->get('Location')));
    }

    public function test_outlook_callback_requires_the_state_it_was_started_with(): void
    {
        $this->actingAs($this->user)->withSession(['calendar_oauth_state' => 'good-state', 'addCalendarFromHome' => 1])
            ->get('/auth/microsoft/calendar?code=ms-code&state=forged')
            ->assertRedirect('/settings/profile')->assertSessionHas('alert-danger');

        $this->actingAs($this->user)->withSession(['calendar_oauth_state' => 'good-state', 'addCalendarFromHome' => 1])
            ->get('/auth/microsoft/calendar?code=ms-code&state=good-state')
            ->assertRedirect(route('home', ['code' => 'ms-code', 'provider' => 'outlook']));
    }

    public function test_yahoo_form_connects_the_calendar_and_returns_to_where_the_user_started(): void
    {
        $this->fakeYahoo();

        $this->actingAs($this->user)
            ->post(route('add_yahoo_calendar'), ['from' => 'addCalendarFromHome', 'email' => 'pat@yahoo.com', 'app_password' => self::APP_PASSWORD])
            ->assertRedirect(route('home'))->assertSessionHas('alert-success');

        $this->assertSame(1, CalendarAccount::where('calendar_provider', CalendarAccount::YAHOO)->count());
    }

    public function test_yahoo_form_with_a_wrong_password_goes_back_with_an_error(): void
    {
        $this->fakeYahoo(401);

        $this->actingAs($this->user)->from('/jtc/add/calendar/addCalendarFromHome')
            ->post(route('add_yahoo_calendar'), ['email' => 'pat@yahoo.com', 'app_password' => 'wrong'])
            ->assertRedirect('/jtc/add/calendar/addCalendarFromHome')->assertSessionHas('alert-danger');
    }
}

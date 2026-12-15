<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Outlook.com calendars through Microsoft Graph, answering in the shape of Google's Calendar API so
 * CalendarController can treat both the same. Personal Microsoft accounts only, like the Microsoft login.
 */
class OutlookCalendar
{
    public const SCOPES = 'offline_access User.Read Calendars.ReadWrite';

    private const AUTH_URL  = 'https://login.microsoftonline.com/consumers/oauth2/v2.0';
    private const GRAPH_URL = 'https://graph.microsoft.com/v1.0';
    private const PAGE_SIZE = 200;
    private const MAX_PAGES = 10;

    private ?string $access_token  = null;
    private ?string $refresh_token = null;

    public static function redirectUri(): string
    {
        return url('/auth/microsoft/calendar');
    }

    public static function authUrl(string $state): string
    {
        return self::AUTH_URL . '/authorize?' . http_build_query([
            'client_id'     => config('services.microsoft.client_id'),
            'response_type' => 'code',
            'redirect_uri'  => self::redirectUri(),
            'scope'         => self::SCOPES,
            'state'         => $state,
        ]);
    }

    public function token($token)
    {
        $this->access_token = $token;

        return $this;
    }

    public function refreshToken($token)
    {
        $this->refresh_token = $token;

        return $this;
    }

    public function connect($code)
    {
        return $this->requestToken(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => self::redirectUri()]);
    }

    public function refresh($token = null)
    {
        return $this->requestToken(['grant_type' => 'refresh_token', 'refresh_token' => $token ?: $this->refresh_token]);
    }

    /** Microsoft has no token revocation endpoint; deleting our copy is all that can be done. */
    public function revoke(): CalendarResult
    {
        return new CalendarResult(true);
    }

    public function userInfo(): CalendarResult
    {
        $response = $this->graph()->get(self::GRAPH_URL . '/me');

        return new CalendarResult($response->successful(), ['email' => $response->json('mail') ?: $response->json('userPrincipalName')]);
    }

    public function calendarList(): CalendarResult
    {
        $response = $this->graph()->get(self::GRAPH_URL . '/me/calendars', ['$top' => self::PAGE_SIZE]);
        $items    = array_map(fn ($calendar) => [
            'id'              => $calendar['id'],
            'summary'         => $calendar['name'],
            'timeZone'        => null,
            'backgroundColor' => ($calendar['hexColor'] ?? '') ?: null,
            'primary'         => !empty($calendar['isDefaultCalendar']),
        ], $response->json('value') ?? []);

        return new CalendarResult($response->successful(), ['items' => $items]);
    }

    public function createCalendar(string $name, ?string $timezone): CalendarResult
    {
        $response = $this->graph()->post(self::GRAPH_URL . '/me/calendars', ['name' => $name]);

        return new CalendarResult($response->successful(), ['id' => $response->json('id'), 'summary' => $response->json('name'), 'timeZone' => $timezone]);
    }

    public function eventsBetween(string $calendar_id, string $start_time, string $end_time): CalendarResult
    {
        $url   = self::GRAPH_URL . '/me/calendars/' . rawurlencode($calendar_id) . '/calendarView';
        $query = [
            'startDateTime' => Carbon::parse($start_time)->format('Y-m-d\TH:i:s\Z'),
            'endDateTime'   => Carbon::parse($end_time)->format('Y-m-d\TH:i:s\Z'),
            '$top'          => self::PAGE_SIZE,
            '$select'       => 'id,subject,start,end,isAllDay,isCancelled',
        ];
        $items = [];

        for ($page = 0; $page < self::MAX_PAGES && $url; $page++) {
            $response = $this->graph()->withHeaders(['Prefer' => 'outlook.timezone="UTC"'])->get($url, $query);

            if ($response->failed()) {
                return new CalendarResult(false, (array) $response->json());
            }

            $items = array_merge($items, array_map([self::class, 'toGoogleEvent'], $response->json('value') ?? []));
            $url   = $this->nextPage($response->json('@odata.nextLink'));
            $query = []; // the next link already carries the query
        }

        return new CalendarResult(true, ['items' => $items]);
    }

    private static function toGoogleEvent(array $event): array
    {
        $time = fn (array $point) => !empty($event['isAllDay'])
            ? ['date' => substr($point['dateTime'], 0, 10), 'timeZone' => 'UTC']
            : ['dateTime' => substr($point['dateTime'], 0, 19) . 'Z', 'timeZone' => 'UTC'];

        return [
            'id'      => $event['id'],
            'status'  => !empty($event['isCancelled']) ? 'cancelled' : 'confirmed',
            'summary' => $event['subject'] ?? null,
            'start'   => $time($event['start']),
            'end'     => $time($event['end']),
        ];
    }

    /** Only follow paging links that stay on Graph: the bearer token must not travel to any other host. */
    private function nextPage(?string $link): ?string
    {
        return $link && str_starts_with($link, self::GRAPH_URL . '/') ? $link : null;
    }

    private function requestToken(array $grant)
    {
        return Http::asForm()->post(self::AUTH_URL . '/token', $grant + [
            'client_id'     => config('services.microsoft.client_id'),
            'client_secret' => config('services.microsoft.client_secret'),
            'scope'         => self::SCOPES,
        ]);
    }

    private function graph()
    {
        return Http::withToken((string) $this->access_token)->acceptJson();
    }
}

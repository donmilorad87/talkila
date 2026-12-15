<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Yahoo calendars over CalDAV, answering in the shape of Google's Calendar API so CalendarController can treat all
 * providers the same. Yahoo offers no OAuth scope for calendars, so the user gives an app password; e-mail and
 * password are kept encrypted in calendar_accounts.access_token and that blob plays the role of the "access token".
 */
class YahooCalendar
{
    private const BASE_URL   = 'https://caldav.calendar.yahoo.com';
    private const MAX_LINES  = 200000;
    private const UTC_FORMAT = 'Y-m-d\TH:i:s\Z';

    private ?string $email    = null;
    private ?string $password = null;

    /** $credentials: ['email' => ..., 'password' => ...]. Nothing is checked here; calendarList() is the real test. */
    public function connect($credentials): CalendarResult
    {
        return new CalendarResult(true, [
            'access_token'  => Crypt::encryptString(json_encode(['email' => $credentials['email'], 'password' => $credentials['password']])),
            'refresh_token' => null,
            'expires_in'    => null,
        ]);
    }

    public function token($token)
    {
        try {
            $credentials    = json_decode(Crypt::decryptString((string) $token), true);
            $this->email    = $credentials['email'] ?? null;
            $this->password = $credentials['password'] ?? null;
        } catch (DecryptException $e) {
            Log::error('Yahoo calendar credentials could not be decrypted: ' . $e->getMessage());
            $this->email = $this->password = null;
        }

        return $this;
    }

    /** An app password stays valid until the user deletes it in their Yahoo account. */
    public function revoke(): CalendarResult
    {
        return new CalendarResult(true);
    }

    public function userInfo(): CalendarResult
    {
        return new CalendarResult($this->email !== null, ['email' => $this->email]);
    }

    public function calendarList(): CalendarResult
    {
        $body = '<?xml version="1.0" encoding="utf-8"?><D:propfind xmlns:D="DAV:" xmlns:C="urn:ietf:params:xml:ns:caldav" xmlns:A="http://apple.com/ns/ical/">'
            . '<D:prop><D:displayname/><D:resourcetype/><A:calendar-color/><C:supported-calendar-component-set/></D:prop></D:propfind>';
        $response = $this->dav('PROPFIND', $this->calendarHome(), $body);

        if ($response === null || $response->failed()) {
            return new CalendarResult(false, ['error' => 'HTTP ' . ($response?->status() ?? 'none')]);
        }

        $items = [];

        foreach ($this->responses($response->body()) as [$xpath, $node]) {
            $components = $xpath->query('.//*[local-name()="comp"]', $node);
            $isCalendar = $xpath->query('.//*[local-name()="resourcetype"]/*[local-name()="calendar"]', $node)->length > 0;
            $hasEvents  = $components->length === 0 || $xpath->query('.//*[local-name()="comp"][@name="VEVENT"]', $node)->length > 0;

            if ($isCalendar && $hasEvents) {
                $items[] = [
                    'id'              => $this->text($xpath, $node, 'href'),
                    'summary'         => $this->text($xpath, $node, 'displayname') ?: 'Yahoo',
                    'timeZone'        => null,
                    'backgroundColor' => substr((string) $this->text($xpath, $node, 'calendar-color'), 0, 7) ?: null, // #RRGGBBAA => #RRGGBB
                    'primary'         => true, // every Yahoo calendar holds real appointments, so all of them count as busy time
                ];
            }
        }

        return new CalendarResult(true, ['items' => $items]);
    }

    /**
     * Folder holding the user's calendars, asked from the server (RFC 6764: principal, then its calendar home) because
     * a Yahoo account that signs in with a non-Yahoo address does not live under that address. Falls back to the
     * documented /dav/{email}/Calendar/ path.
     */
    private function calendarHome(): string
    {
        $path = '/principals/';

        foreach (['current-user-principal', 'calendar-home-set'] as $property) {
            $body = '<?xml version="1.0" encoding="utf-8"?><D:propfind xmlns:D="DAV:" xmlns:C="urn:ietf:params:xml:ns:caldav"><D:prop>'
                . ($property === 'calendar-home-set' ? '<C:calendar-home-set/>' : '<D:current-user-principal/>') . '</D:prop></D:propfind>';
            $response = $this->dav('PROPFIND', $path, $body, '0');
            $path     = null;

            foreach ($response !== null && $response->successful() ? $this->responses($response->body()) : [] as [$xpath, $node]) {
                $href = $xpath->query('.//*[local-name()="' . $property . '"]/*[local-name()="href"]', $node)->item(0);
                $path = $href ? (string) parse_url(trim($href->textContent), PHP_URL_PATH) : $path;
            }

            if (! $path) {
                return '/dav/' . rawurlencode((string) $this->email) . '/Calendar/';
            }
        }

        return $path;
    }

    public function createCalendar(string $name, ?string $timezone): CalendarResult
    {
        return new CalendarResult(false); // not needed: nothing is written to connected calendars
    }

    public function eventsBetween(string $calendar_id, string $start_time, string $end_time): CalendarResult
    {
        $range = sprintf('start="%s" end="%s"', Carbon::parse($start_time)->format('Ymd\THis\Z'), Carbon::parse($end_time)->format('Ymd\THis\Z'));
        // <C:expand> asks the server to turn recurring events into single occurrences in UTC.
        // shortcut: a server that ignores it returns only the first occurrence of a series; expand RRULEs here if that shows up.
        $body = '<?xml version="1.0" encoding="utf-8"?><C:calendar-query xmlns:D="DAV:" xmlns:C="urn:ietf:params:xml:ns:caldav">'
            . "<D:prop><C:calendar-data><C:expand {$range}/></C:calendar-data></D:prop>"
            . "<C:filter><C:comp-filter name=\"VCALENDAR\"><C:comp-filter name=\"VEVENT\"><C:time-range {$range}/></C:comp-filter></C:comp-filter></C:filter>"
            . '</C:calendar-query>';
        $response = $this->dav('REPORT', $calendar_id, $body);

        if ($response === null || $response->failed()) {
            return new CalendarResult(false);
        }

        $items = [];

        foreach ($this->responses($response->body()) as [$xpath, $node]) {
            $items = array_merge($items, self::parseEvents((string) $this->text($xpath, $node, 'calendar-data')));
        }

        return new CalendarResult(true, ['items' => $items]);
    }

    /** iCalendar text => events in Google's shape, times in UTC. Reads only what availability needs. */
    public static function parseEvents(string $ics): array
    {
        $lines  = preg_split('/\r\n|\n|\r/', (string) preg_replace('/\r?\n[ \t]/', '', $ics));
        $events = [];
        $event  = null;
        $nested = 0; // inside VALARM etc., whose properties must not overwrite the event's

        foreach (array_slice($lines, 0, self::MAX_LINES) as $line) {
            if ($line === 'BEGIN:VEVENT') {
                $event = [];
            } elseif ($event === null) {
                continue;
            } elseif ($line === 'END:VEVENT') {
                if (isset($event['UID'], $event['DTSTART'])) {
                    $events[] = self::toGoogleEvent($event);
                }
                $event = null;
            } elseif (str_starts_with($line, 'BEGIN:')) {
                $nested++;
            } elseif (str_starts_with($line, 'END:')) {
                $nested = max(0, $nested - 1);
            } elseif ($nested === 0 && preg_match('/^(UID|SUMMARY|STATUS|DTSTART|DTEND|RECURRENCE-ID)((?:;[^:]*)?):(.*)$/', $line, $match)) {
                $event[$match[1]] = ['params' => $match[2], 'value' => trim($match[3])];
            }
        }

        return $events;
    }

    private static function toGoogleEvent(array $event): array
    {
        $start = self::toUtc($event['DTSTART']);
        $end   = isset($event['DTEND']) ? self::toUtc($event['DTEND']) : null;

        if ($end === null) {
            $end = isset($start['date']) ? ['date' => Carbon::parse($start['date'])->addDay()->format('Y-m-d'), 'timeZone' => 'UTC'] : $start;
        }

        return [
            'id'      => $event['UID']['value'] . (isset($event['RECURRENCE-ID']) ? '_' . $event['RECURRENCE-ID']['value'] : ''),
            'status'  => strtoupper($event['STATUS']['value'] ?? '') === 'CANCELLED' ? 'cancelled' : 'confirmed',
            'summary' => isset($event['SUMMARY']) ? str_replace(['\\n', '\\N', '\\,', '\;', '\\\\'], [' ', ' ', ',', ';', '\\'], $event['SUMMARY']['value']) : null,
            'start'   => $start,
            'end'     => $end,
        ];
    }

    /** DTSTART/DTEND in any of its three forms (date, UTC, local with TZID) => Google-style point in UTC. */
    private static function toUtc(array $property): array
    {
        $value = $property['value'];

        if (strlen($value) === 8) {
            return ['date' => Carbon::createFromFormat('Ymd', $value, 'UTC')->format('Y-m-d'), 'timeZone' => 'UTC'];
        }

        $timezone = 'UTC'; // also used for "floating" times that name no zone

        if (!str_ends_with($value, 'Z') && preg_match('/TZID="?([^";:]+)"?/', $property['params'], $match) && in_array($match[1], timezone_identifiers_list(), true)) {
            $timezone = $match[1];
        }

        return ['dateTime' => Carbon::createFromFormat('Ymd\THis', substr($value, 0, 15), $timezone)->utc()->format(self::UTC_FORMAT), 'timeZone' => 'UTC'];
    }

    /** $path comes from the server or from the calendar list we stored; refuse anything that is not a plain path on Yahoo's host. */
    private function dav(string $method, string $path, string $body, string $depth = '1')
    {
        if ($this->email === null || !str_starts_with($path, '/') || str_contains($path, '..') || str_contains($path, '//')) {
            Log::warning('Yahoo calendar request refused', ['method' => $method, 'has_credentials' => $this->email !== null]);

            return null;
        }

        return Http::withBasicAuth($this->email, (string) $this->password)
            ->withHeaders(['Depth' => $depth])
            ->withBody($body, 'application/xml; charset=utf-8')
            ->send($method, self::BASE_URL . $path);
    }

    /** The <response> elements of a WebDAV multistatus document, each with the XPath object to query it. */
    private function responses(string $xml): array
    {
        $document = new \DOMDocument();

        if ($xml === '' || !@$document->loadXML($xml, LIBXML_NONET)) {
            Log::warning('Yahoo calendar sent a reply that is not XML');

            return [];
        }

        $xpath = new \DOMXPath($document);

        return array_map(fn ($node) => [$xpath, $node], iterator_to_array($xpath->query('//*[local-name()="response"]')));
    }

    private function text(\DOMXPath $xpath, \DOMNode $node, string $name): ?string
    {
        $found = $xpath->query('.//*[local-name()="' . $name . '"]', $node)->item(0);

        return $found ? trim($found->textContent) : null;
    }
}

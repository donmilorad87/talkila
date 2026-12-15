<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\NotifyUserCalendarDisconnected;
use App\Mail\CalendarDisconnected;
use App\Models\CalendarAccount;
use App\Models\Event;
use App\Models\User;
use App\Services\Calendar;
use App\Services\OutlookCalendar;
use App\Services\YahooCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mail;

class CalendarController extends Controller
{
    public Calendar $calendar;

    const GOOGLE = 1;

    const BAD_REQUEST     = 400;
    const UNAUTHENTICATED = 401;

    const TALKILA_COLOR    = '#FFB805';
    const TALKIAL_CALENDAR = 'Talkila Bookings';

    /** Request value of "provider" => calendar_accounts.calendar_provider. No value means Google (older clients). */
    private const PROVIDERS = ['google' => CalendarAccount::GOOGLE, 'outlook' => CalendarAccount::OUTLOOK, 'yahoo' => CalendarAccount::YAHOO];

    public function __construct()
    {
        $this->calendar = new Calendar();
    }

    /** The provider's API client; all three offer the same methods and answer in Google's response shape. */
    private function service(int $provider)
    {
        return match ($provider) {
            CalendarAccount::OUTLOOK => new OutlookCalendar(),
            CalendarAccount::YAHOO   => new YahooCalendar(),
            default                  => $this->calendar,
        };
    }

    /** What the provider needs to open the account: an OAuth code, or for Yahoo an e-mail and app password. */
    private function connectInput(Request $request, int $provider)
    {
        if ($provider !== CalendarAccount::YAHOO) {
            $code = ($request->input('authorization_code') ?: $request->input('server_auth_code')) ?: $request->input('code');

            return is_string($code) && $code !== '' ? urldecode($code) : null;
        }

        $email    = $request->input('email');
        $password = $request->input('app_password');

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! is_string($password) || $password === '') {
            return null;
        }

        return ['email' => $email, 'password' => $password];
    }

    public function connect(Request $request)
    {
        Log::notice("\n\n" . '::CalendarController::connect::$request');
        Log::notice($request->except(['app_password'])); // never log a user's password

        $user     = $request->user();
        $provider = self::PROVIDERS[$request->input('provider', 'google')] ?? null;

        if ($provider === null) {
            return response()->error('Unknown calendar provider.');
        }

        $service = $this->service($provider);
        $code    = $this->connectInput($request, $provider);

        if (! $code) {
            return response()->error([
                'message' => 'Authorization code required.',
                'data'    => [
                    'errors' => [
                        'authorization_code' => 'Authorization code required',
                    ],
                ],
            ]);
        }

        $google_response = $service->connect($code);

        if ($google_response->failed()) {
            Log::warning('::CalendarController::connect token exchange failed', ['provider' => $provider, 'error' => $google_response->json('error')]);

            return response()->error('Something went wrong while adding a new calendar.');
        }

        $access_token  = $google_response->json('access_token');
        $refresh_token = $google_response->json('refresh_token');
        $expires_in    = $google_response->json('expires_in');
        $expires_at    = $expires_in ? now()->addSeconds($expires_in) : null; // Yahoo app passwords do not expire

        $user_info = $service->token($access_token)->userInfo();

        Log::notice("\n\n" . '::CalendarController::connect::$user_info');
        Log::notice(json_encode($user_info->json()));

        if ($user_info->failed() || ! $user_info->json('email')) {
            return response()->error('Something went wrong while getting User Info.');
        }

        $email         = $user_info->json('email');
        $calendar_list = $service->token($access_token)->calendarList();

        // Asked before anything is saved: for Yahoo this is the moment a wrong app password shows.
        if ($calendar_list->failed()) {
            Log::warning('::CalendarController::connect calendar list failed', ['provider' => $provider, 'email' => $email, 'error' => $calendar_list->json('error')]);

            return response()->error(__('SOMETHING_WENT_WRONG'));
        }

        $from_jtc                  = $request->boolean('from_jtc');
        $existing_calendar_account = CalendarAccount::where('email', $email)->where('calendar_provider', $provider)->first();

        if ($existing_calendar_account) {
            $data = [
                'email'             => $email,
                'calendar_provider' => $provider,
                'access_token'      => $access_token,
                'expires_at'        => $expires_at,
                'refresh_token'     => $refresh_token ?: $existing_calendar_account->refresh_token,
            ];
        } else {
            $data = [
                'calendar_provider' => $provider,
                'email'             => $email,
                'access_token'      => $access_token,
                'refresh_token'     => $refresh_token,
                'expires_at'        => $expires_at,
            ];

            if ($from_jtc) {
                $data['state'] = CalendarAccount::SUPPLIER_ONLY;
            }
        }

        $data['is_primary'] = $this->getPrimaryStatus($data);

        $calendar_account = $request->user()
            ->calendarAccounts()
            ->updateOrCreate([
                'email'             => $email,
                'calendar_provider' => $provider,
            ], $data);

        $has_talkila_calendar = false;
        $added_calendar       = [];

        foreach ($calendar_list->json('items') as $calendar) {
            if ($calendar['summary'] == self::TALKIAL_CALENDAR) {
                $has_talkila_calendar = true;
            }

            $calendar = $user->calendars()
                ->updateOrCreate(
                    [
                        'calendar_account_id' => $calendar_account->id,
                        'calendar_id'         => $calendar['id'],
                    ],
                    [
                        'name'     => $calendar['summary'],
                        'timezone' => $calendar['timeZone'] ?? null,
                        'color'    => $calendar['summary'] == self::TALKIAL_CALENDAR ? self::TALKILA_COLOR : ($calendar['backgroundColor'] ?? null),
                        // Google names the main calendar after the e-mail; Outlook and Yahoo flag theirs as primary.
                        'state'    => ! empty($calendar['primary']) || in_array($calendar['summary'], [$email, self::TALKIAL_CALENDAR]),
                    ]
                );

            $added_calendar[] = $calendar;
        }

        if (! $has_talkila_calendar && $calendar_account->is_primary && $provider !== CalendarAccount::YAHOO) {
            $calendar_insertion = $service
                ->token($access_token)
                ->createCalendar(self::TALKIAL_CALENDAR, $this->getTimezone($request));

            if ($calendar_insertion->failed()) {
                Log::notice("\n\n" . '::CalendarController::connect::$calendar_insertion');
                Log::notice(json_encode($calendar_insertion->json()));
            } else {
                $user->calendars()->create([
                    'calendar_account_id' => $calendar_account->id,
                    'calendar_id'         => $calendar_insertion->json('id'),
                    'name'                => $calendar_insertion->json('summary'),
                    'timezone'            => $calendar_insertion->json('timeZone'),
                    'color'               => self::TALKILA_COLOR,
                ]);
            }
        }

        $calendar = $calendar_account->with([
            'calendars' => function ($query) {
                $query->select(['id', 'calendar_account_id', 'calendar_id', 'name', 'color', 'state']);
            },
        ])
            ->get(['id', 'email', 'calendar_provider as type', 'state', 'is_primary'])
            ->where('id', $calendar_account->id)
            ->map(function ($calendar_account) {
                if ($calendar_account->calendars->count() != 0) {
                    $calendar_account->calendars->map(function ($calendar) {
                        unset($calendar->calendar_account_id);
                    });
                }

                return $calendar_account;
            })
            ->first();

        return response()->success([
            'message' => __('SUCCESSFULLY_ADDED_CALENDAR'),
            'data'    => $calendar,
        ]);
    }

    public function disconnect(Request $request, $calendar_id)
    {
        Log::notice("\n\n" . '::CalendarController::disconnect::$request');
        Log::notice($request->all());

        Log::notice("\n\n" . '::CalendarController::disconnect::$calendar_id');
        Log::notice($calendar_id);

        try {
            DB::beginTransaction();

            $user             = $request->user();
            $calendar_account = CalendarAccount::find($calendar_id);

            // Checked before anything is touched: this used to run after other users' accounts were already deleted.
            if (! $calendar_account) {
                DB::rollBack();

                return response()->error(__('SOMETHING_WENT_WRONG'), 404);
            }

            if ($calendar_account->user_id != $user->id) {
                DB::rollBack();

                return response()->error(__('SOMETHING_WENT_WRONG'), 403);
            }

            $service                  = $this->service((int) $calendar_account->calendar_provider);
            $other_calendars_accounts = CalendarAccount::query()
                ->where('user_id', '!=', $user->id)
                ->where('email', $calendar_account->email)
                ->where('calendar_provider', $calendar_account->calendar_provider)
                ->get();

            $this->handleExpiredTokens($user, $calendar_account);

            $access_token             = $calendar_account->access_token;

            if ($user->calendarAccounts->count() > 1 && $calendar_account->is_primary) {
                DB::rollBack();

                return response()->error('Cannot remove primary Calendar.');
            }

            foreach ($other_calendars_accounts as $other_calendars_account) {
                foreach ($other_calendars_account->calendars as $other_calendar) {
                    $other_calendar->delete();
                }

                $user = $other_calendar->user()->withTrashed()->first();

                Mail::to($user->email)->queue(new CalendarDisconnected($user, $other_calendars_account));
                NotifyUserCalendarDisconnected::dispatch($user);

                $other_calendars_account->delete();
            }

            foreach ($calendar_account->calendars as $calendar) {
                if (! is_null($calendar->resource_id) && ! is_null($calendar->watcher_id)) {
                    $watcher = $this->calendar
                        ->token($access_token)
                        ->unwatch($calendar);

                    Log::notice("\n\n" . '::CalendarController::events::$watcher');
                    Log::notice(json_encode($watcher->json()));

                    if ($watcher->failed()) {
                        DB::rollBack();

                        return response()->error(__('SOMETHING_WENT_WRONG'));
                    }
                }

                $calendar->delete();
            }

            $service->token($access_token)->revoke();

            $calendar_account->delete();

            DB::commit();

            return response()->success([
                'message' => __('SUCCESSFULLY_DISCONNECTED_CALENDAR'),
            ]);
        } catch (\Exception $exception) {
            DB::rollBack();
            Log::error('::CalendarController::disconnect failed: ' . $exception->getMessage(), ['calendar_account' => $calendar_id]);

            return response()->error(__('SOMETHING_WENT_WRONG'));
        }
    }

    public function refreshToken($user, $calendar)
    {
        Log::notice("\n\n" . '::CalendarController::refreshToken::$calendar');
        Log::notice(json_encode($calendar));

        $refresh_token = $user->getCalendarRefreshToken($calendar);

        $response = $this->service((int) $calendar->calendar_provider)->refreshToken($refresh_token)->refresh();

        if ($response->failed()) {
            Log::warning('::CalendarController::refreshToken failed', ['calendar_account' => $calendar->id, 'error' => $response->json('error')]);

            return response()->error(__('SOMETHING_WENT_WRONG'));
        }

        $calendar->update([
            'access_token'  => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token') ?: $refresh_token, // Microsoft rotates refresh tokens
            'expires_at'    => now()->addSeconds($response->json('expires_in')),
        ]);

        return response()->success([
            'message' => 'Successfully refreshed access token.',
            'data'    => [
                'access_token' => $response->json('access_token'),
            ],
        ]);
    }

    public function calendars(Request $request)
    {
        Log::notice("\n\n" . '::CalendarController::calendars::$request');
        Log::notice($request->all());

        try {
            if ($request->user()->calendarAccounts->isEmpty()) {
                return response()->success(__('CALENDAR_NOT_CONNECTED'));
            }

            $calendar_accounts = $request->user()
                ->calendarAccounts()
                ->with([
                    'calendars' => function ($query) {
                        $query->select(['id', 'calendar_account_id', 'calendar_id', 'name', 'color', 'state']);
                    },
                ])
                ->get(['id', 'email', 'calendar_provider as type', 'state', 'is_primary'])
                ->map(function ($calendar_account) {
                    if ($calendar_account->calendars->count() != 0) {
                        $calendar_account->calendars->map(function ($calendar) {
                            unset($calendar->calendar_account_id);
                        });
                    }

                    return $calendar_account;
                });

            return response()->success([
                'message' => __('LIST_CALENDAR'),
                'data'    => [
                    'calendar_accounts' => $calendar_accounts,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->error(__('SOMETHING_WENT_WRONG'));
        }
    }

    public function events(Request $request, User $user, \App\Models\Calendar $calendar)
    {
        Log::notice("\n\n" . '::CalendarController::events::$request');
        Log::notice($request->all());

        Log::notice("\n\n" . '::CalendarController::events::$calendar');
        Log::notice(json_encode($calendar));

        try {
            $this->handleExpiredTokens($user, $calendar);

            $provider     = (int) $calendar->calendarAccount->calendar_provider;
            $access_token = $user->getCalendarAccessToken($calendar->refresh());
            $calendar_id  = urlencode($calendar->calendar_id);
            $start_time   = $this->getEventsStartTime($request);
            $end_time     = $this->getEventsEndTime($request);

            $events = $this->service($provider)
                ->token($access_token)
                ->eventsBetween($calendar->calendar_id, $start_time, $end_time);

            if ($events->failed()) {
                Log::warning('::CalendarController::events fetch failed', ['calendar' => $calendar->id, 'provider' => $provider]);

                return response()->error(__('SOMETHING_WENT_WRONG'));
            }

            if ($events->json('nextSyncToken') !== null) {
                $calendar->update([
                    'sync_token' => $events->json('nextSyncToken'),
                ]);
            }

            $event_ids = [];

            foreach ($events->json('items') ?? [] as $event) {
                $event = Event::query()
                    ->updateOrCreate(
                        [
                            'event_id' => $event['id'],
                        ],
                        [
                            'status'       => $event['status'],
                            'name'         => $event['summary'] ?? 'No title',
                            'start_time'   => $event['start']['dateTime'] ?? $event['start']['date'],
                            'end_time'     => $event['end']['dateTime'] ?? $event['end']['date'],
                            'is_whole_day' => isset($event['start']['date']) && isset($event['end']['date']),
                            'timezone'     => $event['start']['timeZone'] ?? $calendar->timezone,
                        ]
                    );

                $event_ids[] = $event->id;
            }

            $calendar->events()->sync($event_ids, false);
            $user->events()->sync($event_ids, false);

            // Push notifications exist only for Google; Outlook and Yahoo are refreshed by the scheduled sync.
            if ($provider !== CalendarAccount::GOOGLE) {
                return $events->json();
            }

            $watcher = $this->calendar
                ->token($access_token)
                ->calendar($calendar_id)
                ->event()
                ->watch();

            Log::notice("\n\n" . '::CalendarController::events::$watcher');
            Log::notice(json_encode($watcher->json()));

            if ($watcher->failed()) {
                return response()->error(__('SOMETHING_WENT_WRONG'));
            }

            $calendar->update([
                'resource_id' => $watcher->json('resourceId'),
                'watcher_id'  => $watcher->json('id'),
            ]);

            return $events->json();
        } catch (\Exception $exception) {
            Log::error($exception->getFile() . ' ' . $exception->getMessage() . ' ' . $exception->getLine());

            return response()->error(__('SOMETHING_WENT_WRONG'));
        }
    }

    public function storeEvent(Request $request, User $user, \App\Models\Calendar $calendar)
    {
        Log::notice("\n\n" . '::CalendarController::storeEvent::$request');
        Log::notice($request->all());

        Log::notice("\n\n" . '::CalendarController::storeEvent::$calendar');
        Log::notice(json_encode($calendar));

        $this->handleExpiredTokens($user, $calendar);

        $access_token = $user->getCalendarAccessToken($calendar);
        $calendar_id  = urlencode($calendar->calendar_id);
        $data         = $request->input('data');

        $event = $this->calendar
            ->token($access_token)
            ->calendar($calendar_id)
            ->event()
            ->insert($data);

        Log::notice("\n\n" . '::CalendarController::storeEvent::$event');
        Log::notice(json_encode($event->json()));

        if ($event->failed()) {
            return response()->error(__('SOMETHING_WENT_WRONG'));
        }

        return response()->success([
            'message' => __('SUCCESSFULLY_ADDED_EVENT'),
            'data'    => $event->json(),
        ]);
    }

    public function updateEvent(Request $request, User $user, \App\Models\Calendar $calendar, $event_id)
    {
        Log::notice("\n\n" . '::CalendarController::updateEvent::$request');
        Log::notice($request->all());

        Log::notice("\n\n" . '::CalendarController::updateEvent::$calendar');
        Log::notice(json_encode($calendar));

        Log::notice("\n\n" . '::CalendarController::updateEvent::$event_id');
        Log::notice(json_encode($event_id));

        $this->handleExpiredTokens($user, $calendar);

        $access_token = $user->getCalendarAccessToken($calendar);
        $calendar_id  = urlencode($calendar->calendar_id);
        $data         = $request->input('data');

        $event = $this->calendar
            ->token($access_token)
            ->calendar($calendar_id)
            ->event($event_id)
            ->put($data);

        Log::notice("\n\n" . '::CalendarController::updateEvent::$event');
        Log::notice(json_encode($event->json()));

        if ($event->failed()) {
            return response()->error(__('SOMETHING_WENT_WRONG'));
        }

        return response()->success([
            'message' => __('SUCCESSFULLY_UPDATED_EVENT'),
            'data'    => $event->json(),
        ]);
    }

    public function patchEvent(Request $request, User $user, \App\Models\Calendar $calendar, $event_id)
    {
        Log::notice("\n\n" . '::CalendarController::patchEvent::$request');
        Log::notice($request->all());

        Log::notice("\n\n" . '::CalendarController::patchEvent::$calendar');
        Log::notice(json_encode($calendar));

        Log::notice("\n\n" . '::CalendarController::patchEvent::$event_id');
        Log::notice(json_encode($event_id));

        $this->handleExpiredTokens($user, $calendar);

        $access_token = $user->getCalendarAccessToken($calendar);
        $calendar_id  = urlencode($calendar->calendar_id);
        $data         = $request->input('data');

        $event = $this->calendar
            ->token($access_token)
            ->calendar($calendar_id)
            ->event($event_id)
            ->patch($data);

        Log::notice("\n\n" . '::CalendarController::patchEvent::$event');
        Log::notice(json_encode($event->json()));

        if ($event->failed()) {
            return response()->error(__('SOMETHING_WENT_WRONG'));
        }

        return response()->success([
            'message' => 'Successfully patched Calendar event.',
            'data'    => $event->json(),
        ]);
    }

    public function cancelEvent(Request $request, User $user, \App\Models\Calendar $calendar, $event_id)
    {
        Log::notice("\n\n" . '::CalendarController::cancelEvent::$request');
        Log::notice($request->all());

        Log::notice("\n\n" . '::CalendarController::cancelEvent::$calendar');
        Log::notice(json_encode($calendar));

        Log::notice("\n\n" . '::CalendarController::cancelEvent::$event_id');
        Log::notice(json_encode($event_id));

        $this->handleExpiredTokens($user, $calendar);

        $access_token = $user->getCalendarAccessToken($calendar);
        $calendar_id  = urlencode($calendar->calendar_id);

        $data = [
            "status" => 'cancelled',
        ];

        $event = $this->calendar
            ->token($access_token)
            ->calendar($calendar_id)
            ->event($event_id)
            ->patch($data);

        Log::notice("\n\n" . '::CalendarController::cancelEvent::$event');
        Log::notice(json_encode($event->json()));

        if ($event->failed()) {
            return response()->error(__('SOMETHING_WENT_WRONG'));
        }

        return response()->success([
            'message' => __('SUCCESSFULLY_CANCELLED_EVENT'),
            'data'    => $event->json(),
        ]);
    }

    public function accountState(Request $request)
    {
        Log::notice("\n\n" . '::CalendarController::accountState::$request');
        Log::notice($request->all());

        try {
            $calendar = CalendarAccount::find($request->input('calendar_id'));

            if (! $calendar) {
                return response()->error(__('SOMETHING_WENT_WRONG'), 404);
            }

            if ($calendar->user_id != $request->user()->id) {
                return response()->error(__('SOMETHING_WENT_WRONG'), 403);
            }

            $calendar->update([
                'state' => $request->input('state'),
            ]);

            return response()->success(__('SUCCESSFULLY SET CALENDAR ACCOUNT STATE'));
        } catch (\Exception $e) {
            Log::notice("\n\n" . '::CalendarController::accountState::$exception');
            Log::notice($e->getMessage());

            return response()->error(__('SOMETHING_WENT_WRONG'));
        }
    }

    public function calendarState(Request $request)
    {
        Log::notice("\n\n" . '::CalendarController::calendarState::$request');
        Log::notice($request->all());

        try {
            $calendar = \App\Models\Calendar::find($request->input('calendar_id'));

            if (! $calendar) {
                return response()->error(__('SOMETHING_WENT_WRONG'), 404);
            }

            if ($calendar->user_id != $request->user()->id) {
                return response()->error(__('SOMETHING_WENT_WRONG'), 403);
            }

            $calendar->update([
                'state' => $request->input('state'),
            ]);

            return response()->success(__('SUCCESSFULLY_SET_CALENDAR_STATE'));
        } catch (\Exception $e) {
            Log::notice("\n\n" . '::CalendarController::calendarState::$exception');
            Log::notice($e->getMessage());

            return response()->error(__('SOMETHING_WENT_WRONG'));
        }
    }

    public function setPrimaryCalendar(Request $request, $calendar_id)
    {
        Log::notice("\n\n" . '::CalendarController::setPrimaryCalendar::$request');
        Log::notice($request->all());

        try {
            $calendar_account = CalendarAccount::find($calendar_id);
            $user             = $request->user();

            if (! $calendar_account) {
                return response()->error(__('SOMETHING_WENT_WRONG'), 404);
            }

            if ($calendar_account->user_id != $request->user()->id) {
                return response()->error(__('SOMETHING_WENT_WRONG'), 403);
            }

            $user->calendarAccounts()->update([
                'is_primary' => false,
            ]);

            $calendar_account->update([
                'is_primary' => true,
            ]);

            $talkila_calendar = $calendar_account->calendars()->where('name', self::TALKIAL_CALENDAR)->first();

            if (! $talkila_calendar) {
                $this->handleExpiredTokens($user, $calendar_account);
                $access_token       = $user->getCalendarAccessToken($calendar_account->refresh());
                $calendar_insertion = $this->service((int) $calendar_account->calendar_provider)
                    ->token($access_token)
                    ->createCalendar(self::TALKIAL_CALENDAR, $this->getTimezone($request));

                if ($calendar_insertion->failed()) {
                    Log::notice("\n\n" . '::CalendarController::connect::$calendar_insertion');
                    Log::notice(json_encode($calendar_insertion->json()));
                } else {
                    $request->user()->calendars()->create([
                        'calendar_account_id' => $calendar_account->id,
                        'calendar_id'         => $calendar_insertion->json('id'),
                        'name'                => $calendar_insertion->json('summary'),
                        'timezone'            => $calendar_insertion->json('timeZone'),
                        'color'               => self::TALKILA_COLOR,
                    ]);
                }
            }

            return response()->success(__('SUCCESSFULLY_SET_CALENDAR_ACCOUNT_PRIMARY'));
        } catch (\Exception $e) {
            Log::notice("\n\n" . '::CalendarController::setPrimaryCalendar::$exception');
            Log::notice($e->getMessage());

            return response()->error(__('SOMETHING_WENT_WRONG'));
        }
    }

    public function watch(Request $request, \App\Models\Calendar $calendar)
    {
        Log::notice('Request', $request->all());
        Log::notice('X-Goog-Channel-ID' . ' : ' . $request->header('x-goog-channel-id'));
        Log::notice('X-Goog-Channel-Token' . ' : ' . $request->header('x-goog-channel-token'));
        Log::notice('X-Goog-Channel-Expiration' . ' : ' . $request->header('x-goog-channel-expiration'));
        Log::notice('X-Goog-Resource-ID' . ' : ' . $request->header('x-goog-resource-id'));
        Log::notice('X-Goog-Resource-URI' . ' : ' . $request->header('x-goog-resource-uri'));
        Log::notice('X-Goog-Resource-State' . ' : ' . $request->header('x-goog-resource-state'));
        Log::notice('X-Goog-Message-Number' . ' : ' . $request->header('x-goog-message-number'));
        Log::notice('Calendar', $calendar->toArray());
        // $this->events($request, $calendar->user, $calendar);
    }

    protected function handleExpiredTokens($user, $calendar)
    {
        if ($user->calendarAccounts->isEmpty()) {
            return;
        }

        switch (class_basename(get_class($calendar))) {
            case 'Calendar':
                $expires_at = $calendar->calendarAccount->expires_at;
                $calendar   = $calendar->calendarAccount;
                break;
            case 'CalendarAccount':
                $expires_at = $calendar->expires_at;
                break;
        }

        if ($expires_at && now() > $expires_at) { // Yahoo app passwords have no expiry
            return $this->refreshToken($user, $calendar)->getData(true);
        }
    }

    protected function getTimezone(Request $request)
    {
        $timezone = $request->header('Time-Zone-Offset-UTC') ?? $request->user()->timezone;
        $hours    = $timezone / 60;
        $minutes  = str_pad($timezone % 60, 2, 0);
        $seconds  = $hours * 60 * 60 + $minutes * 60;

        return timezone_name_from_abbr('', $seconds, 1) ?: null;
    }

    protected function getPrimaryStatus($data): bool
    {
        $is_primary        = false;
        $user              = auth()->user();
        $existing_calendar = $user->calendarAccounts()->where('email', $data['email'])->where('calendar_provider', $data['calendar_provider'])->first();

        if ($user->calendarAccounts()->count() == 0) {
            $is_primary = true;
        }

        if ($existing_calendar) {
            $is_primary = $existing_calendar->is_primary;
        }

        return $is_primary;
    }

    protected function getEventsStartTime(Request $request): string
    {
        $start_time = $request->has('start_time')
            ? Carbon::parse($request->input('start_time'))->format('Y-m-d 00:00:00')
            : now()->format('Y-m-d 00:00:00');
        return $start_time;
    }

    protected function getEventsEndTime(Request $request): string
    {
        return $request->has('end_time')
            ? Carbon::parse($request->input('end_time'))->format('Y-m-d 00:00:00')
            : now()->addMonths(2)->format('Y-m-d 00:00:00');
    }
}

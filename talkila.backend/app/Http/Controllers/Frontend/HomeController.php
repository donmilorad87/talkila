<?php

namespace App\Http\Controllers\Frontend;

use App\Entity\RoomStates;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Api\V1\Admin\BillingAddressApiController;
use App\Http\Controllers\Api\V1\Admin\CalendarController;
use App\Http\Controllers\Api\V1\Admin\CreditCardController;
use App\Http\Controllers\Api\V1\Admin\JoinTheClubApiController;
use App\Http\Controllers\Api\V1\Admin\PaymentMethodController;
use App\Http\Controllers\Api\V1\Admin\ProfileVerificationApiController;
use App\Http\Controllers\Api\V1\Admin\TalkCategoriesApiController;
use App\Http\Controllers\Api\V1\Admin\TalksApiController;
use App\Http\Controllers\Api\V1\Admin\VATController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\FrontendApiCalls\UserProfileApiController;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApiRequests\UpdateTalkRequest;
use App\Models\Booking;
use App\Models\BookingJoinToken;
use App\Models\SocketRoom;
use App\ModelsApi\Talk;
use App\ModelsApi\User;
use App\Services\OutlookCalendar;
use BlazingSun\Gdpr\Facades\Gdpr;
use BlazingSun\Gdpr\Settings;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class HomeController extends Controller
{
    /**
     * Show the application dashboard.
     *
     * @return Renderable
     */

    /**
     * A User model.
     */
    public User $user;

    public function __construct()
    {
        $this->user = new User;
    }

    public function faq()
    {

        return view('frontend.pages.faq', [
            'page_name' => __('FAQ'),
        ]
        );
    }

    public function verificationEmail(Request $request)
    {
        $request->merge(['api_call' => true]);
        $sendVerificationObject = new UsersController;
        $sendVerification = $sendVerificationObject->registrationVerification($request)->getData(true);
        Session::flash('alert-success', $sendVerification['message']);
        $route = 'courses';

        if (! $sendVerification['success']) {
            $route = 'login';
        }

        return redirect()->route($route)->with('user_email', $request->input('user_email'));
    }

    public function jtc_welcome(Request $request)
    {
        if (auth()->user()->jtc?->state) {
            return redirect()->route('home');
        }

        if (auth()->user()->jtc?->jtc_started === true) {

            $array = [
                'step_1' => auth()->user()->jtc?->step_1,
                'step_2' => auth()->user()->jtc?->step_2,
                'step_3' => auth()->user()->jtc?->step_3,
                'step_4' => auth()->user()->jtc?->step_4,
            ];

            $step = '';
            foreach ($array as $key => $value) {

                if (! $array[$key]) {
                    $step = $key;
                    break;
                }
            }

            switch ($step) {
                case 'step_1':

                    if (auth()->user()->parnter_id) {

                        return redirect()->route('jtc2_add_your_first_talk');
                    } else {
                        return redirect()->route('jtc2_create_profile');
                    }

                    break;
                case 'step_2':
                    return redirect()->route('jtc2_add_your_first_talk');
                    break;
                case 'step_3':
                    return redirect()->route('jtc2_set_availabilities');
                    break;
                case 'step_4':
                    return redirect()->route('jtc2_verify_account');
                    break;

            }
        }

        return view('frontend.pages.jtc_welcome', [
            'page_name' => __('JOIN_THE_CLUB'),
        ]);
    }

    public function jtc_start()
    {
        $this->user->current()->startJTC();

        return response()->success(__('SUCCESSFULLY_STARTED_JTC_PROCESS'));
    }

    public function teacherTalks(Request $request)
    {
        $teacherId = $request->input('teacherId');
        $talk_type = $request->input('talk_type');
        $offset = $request->input('offset');
        $limit = $request->input('limit');

        $request->merge(['call_type' => $talk_type]);
        $request->merge(['offset' => $offset]);
        $request->merge(['limit' => $limit]);

        if (! empty(auth()->user()->id)) {

            $userPrivateTalksObject = new UserProfileApiController;
            $userPrivateTalks = $userPrivateTalksObject->teacherTalks($request, $teacherId)->getData(true);
        } else {

            $userPrivateTalksObject = new TalksApiController;
            $userPrivateTalks = $userPrivateTalksObject->teacherTalks($request, $teacherId)->getData(true);
        }

        if ($talk_type == 1) {

            $teacher_username = $request->input('teacher_username', '');

            $userObject = new UserProfileApiController;
            $userData = $userObject->show($request, $teacher_username)->getData(true);

            return [
                'html' => view('frontend.partials.pages.profile.courses_profile', [
                    'userPrivateTalks' => $userPrivateTalks['data'] ?? [],
                    'userData' => $userData['data'] ?? [],
                ])->render(),
                'htmlMobile' => view('frontend.partials.pages.profile.course_mobile_overview', [
                    'userPrivateTalks' => $userPrivateTalks['data'] ?? [],
                    'userData' => $userData['data'] ?? [],
                ])->render(),
                'success' => true,
            ];
        } elseif ($talk_type == 2) {
            return [
                'html' => view('frontend.partials.pages.courses.profile_show_more_talks', [
                    'request' => $request,
                    'type' => $talk_type,
                    'bookTalk' => true,
                    'supervisor' => $offset,
                    'totalDowntownAbsents' => $limit,
                    'userPrivateTalks' => $userPrivateTalks['data'] ?? [],
                ])->render(),
                'poruka' => true,
                '$offset' => $offset,
                '$limit' => $limit,
                'success' => true,
            ];
        } else {
            return [
                'message' => __('ATTRIBUTE_REQUIRED', ['attribute' => 'Talk type']),
                'type' => $talk_type,
                'success' => true,
            ];
        }
    }

    public function index(Request $request)
    {

        if ($request->has('code')) {

            if (session()->get('addCalendarFromHome') == 1) {

                session()->forget('addCalendarFromHome');

                $addCalendar = new CalendarController;
                $addCalendarData = $addCalendar->connect($request)->getData(true);

                /* if ($addCalendarData['success']) {
                    Session::flash('alert-info', $addCalendarData['message']  . ' Calendar provider: Google');
                } */
            }
        } else {
            session()->forget('addCalendarFromHome');
        }

        $loggedUser = auth()->user();

        if (! empty($loggedUser) && $loggedUser->userRole() == 'Admin') {
            return redirect()->route('admin.home');
        }

        if (! isset($loggedUser->id)) {
            return view('frontend.pages.home');
        } else {
            if (isset($_COOKIE['partner_affiliate_started']) && ! empty($_COOKIE['partner_affiliate_started'])) {

                unset($_COOKIE['partner_affiliate_started']);
                setcookie('partner_affiliate_started', null, -1, '/');

            }
        }

        if ($request->user()->type != User::TYPE['supplier']) {
            return redirect()->route('courses');
        }

        /* Call Type Change */

        $userPrivateTalksObject = new TalksApiController;
        $userPrivateTalks = $userPrivateTalksObject->teacherTalks($request, auth()->user()->id)->getData(true);

        $request->headers->set('Time-Zone-Offset-UTC', getLocalTimeZone());
        $userAvailabilityObject = new JoinTheClubApiController;
        $userAvailability = $userAvailabilityObject->getUserAvailability($request, auth()->user()->id)->getData(true);

        $calendars = new CalendarController;
        $calendarsData = $calendars->calendars($request)->getData(true);

        return view('frontend.pages.home_logged', [

            'userPrivateTalks' => $userPrivateTalks['data'] ?? [],

            'userAvailability' => $userAvailability['data'] ?? [],

            'page_name' => __('HOME'),
            'calendarsData' => $calendarsData['data'] ?? [],
        ]);
    }

    /**
     * "Add calendar": without ?provider it shows the Google / Outlook / Yahoo choice, with one it starts that provider's
     * consent screen. $from remembers which page to come back to. A user can repeat this to connect several calendars.
     */
    public function add_jtc_calendar(Request $request, $from)
    {
        session()->forget(['addCalendarFromJtc', 'addCalendarFromHome']);

        if (in_array($from, ['addCalendarFromJtc', 'addCalendarFromHome'], true)) {
            session()->put($from, 1);
        }

        switch ($request->query('provider')) {
            case 'google':
                return redirect('https://accounts.google.com/o/oauth2/v2/auth?scope=https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/calendar.readonly https://www.googleapis.com/auth/calendar.app.created&access_type=offline&include_granted_scopes=true&response_type=code&state=state_parameter_passthrough_value&redirect_uri='.config('services.google.calendar_redirect').'&client_id='.config('services.google.client_id'));
            case 'outlook':
                $state = Str::random(40);
                session()->put('calendar_oauth_state', $state);

                return redirect(OutlookCalendar::authUrl($state));
            default:
                return view('frontend.pages.add_calendar', ['from' => $from]);
        }
    }

    /** Yahoo has no consent screen: the user types their Yahoo e-mail and an app password into our own form. */
    public function add_yahoo_calendar(Request $request)
    {
        $request->merge(['provider' => 'yahoo']);
        $result = (new CalendarController)->connect($request)->getData(true);

        if (empty($result['success'])) {
            Session::flash('alert-danger', __('YAHOO_CALENDAR_FAILED'));

            return back()->withInput($request->only('email'));
        }

        Session::flash('alert-success', __('SUCCESSFULLY_ADDED_CALENDAR'));

        return redirect()->route($request->input('from') === 'addCalendarFromHome' ? 'home' : 'settings_profile');
    }

    public function getUserAvailability(Request $request, $userId = null)
    {
        $request->merge(['user_id' => auth()->user()->id]);
        $request->headers->set('Time-Zone-Offset-UTC', getLocalTimeZone());
        $userAvailabilityObject = new UserProfileApiController;
        $userAvailability = $userAvailabilityObject->getUserAvailability($request)->getData(true);

        $start = strtotime('00:00');
        $end = strtotime('23:45');
        $lowestTime = null;
        $highestTime = null;
        $takenTime = [];

        if (! empty($userAvailability['data'])) {
            foreach ($userAvailability['data'] as $availability) {
                $weekday = [];
                if (! $availability['state']) {
                    continue;
                }
                if (empty($takenTime[$availability['weekday']])) {
                    for ($i = $start; $i <= $end; $i = $i + 15 * 60) {
                        $time = date('H:i:s', $i);
                        array_push($weekday, $time);
                    }
                    $takenTime[$availability['weekday']] = $weekday;
                }
                if (empty($lowestTime)) {
                    $lowestTime = $availability['start_time'];
                } else {
                    if (strtotime($availability['start_time']) < strtotime($lowestTime)) {
                        $lowestTime = $availability['start_time'];
                    }
                }

                if (empty($highestTime)) {
                    $highestTime = $availability['end_time'];
                } else {
                    if (strtotime($availability['end_time']) > strtotime($highestTime)) {
                        $highestTime = $availability['end_time'];
                    }
                }
                foreach ($takenTime[$availability['weekday']] as $key => $day) {
                    if (strtotime($day) >= strtotime($availability['start_time']) && strtotime($day) <= strtotime(
                        $availability['end_time']
                    )) {
                        unset($takenTime[$availability['weekday']][$key]);
                    }
                }
            }
        }

        return response()->json([
            'availability' => $userAvailability['data'] ?? [],
            'takenTime' => $takenTime,
            'lowestTime' => $lowestTime != '00:00:00' ? date(
                'H:i',
                strtotime('-15 minutes', strtotime($lowestTime))
            ) : date('H:i', strtotime($lowestTime)),
            'highestTime' => $highestTime != '00:00:00' ? date(
                'H:i',
                strtotime('+15 minutes', strtotime($highestTime))
            ) : date('H:i', strtotime($highestTime)),
        ]);
    }

    public function affiliateRefereeHash(Request $request, $affiliateRefereeHash)
    {
        $loggedUser = $request->user();

        // Affiliate attribution is marketing: only with consent (config/gdpr.php "affiliate").
        if (Gdpr::consent()->has('affiliate') && ! isset($_COOKIE['affiliateRefereeHash']) && ! isset($loggedUser->id)) {
            setcookie('affiliateRefereeHash', $affiliateRefereeHash, time() + (24 * 3600 * 30), '/lp');
            setcookie('affiliateRefereeHash', $affiliateRefereeHash, time() + (24 * 3600 * 30), '/account/signup');
            setcookie('affiliateRefereeHash', $affiliateRefereeHash, time() + (24 * 3600 * 30), '/account/login');
            setcookie(
                'affiliateRefereeHash',
                $affiliateRefereeHash,
                time() + (24 * 3600 * 30),
                '/login/facebook/callback'
            );
            setcookie(
                'affiliateRefereeHash',
                $affiliateRefereeHash,
                time() + (24 * 3600 * 30),
                '/login/google/callback'
            );
        }

        return redirect()->route('home');
    }

    public function updateTalk(UpdateTalkRequest $request, Talk $talk)
    {

        if (! $request->has('talkId')) {
            return response()->json([
                'message' => __('ATTRIBUTE_REQUIRED', ['attribute' => 'Talk ID']),
                'success' => false,
            ]);
        }

        $updateTalkDataObject = new TalksApiController;
        $updateTalkData = $updateTalkDataObject->update($request, $talk)->getData(true);

        return response()->json([
            'message' => $updateTalkData['message'],
            'success' => $updateTalkData['success'],
        ]);
    }

    public function account_verification(Request $request)
    {
        if (! auth()->user()->id) {
            return redirect()->route('login');
        }

        $userVerificationsObject = new ProfileVerificationApiController;
        $userVerifications = $userVerificationsObject->profileVerification($request)->getData(true);

        return view('frontend.pages.account_verification', [
            'page_name' => __('BOOKINGS'),
            'userVerifications' => $userVerifications['data'] ?? [],
        ]);
    }

    public function video_conference(Request $request)
    {
        // No talk right now: send only the message (and the next talk), never the call interface or its scripts.
        // The mobile app (fromApp) brings its own call data and always gets the call page.
        if (! $request->has('fromApp') && ! ($room = $this->currentCallRoom(auth()->id()))) {
            $next = Booking::nextTalkMessage(auth()->user());

            return view('frontend.pages.no_talk', [
                'bodyClass' => 'no_talk',
                'message' => $next ? __('NO_TALK_NOW') : __('NO_TALKS'), // upcoming talk booked → "none right now", else "no talks"
                'next' => $next,
            ]);
        }

        $loggedUserData = UserController::loggedUserData($request);

        $user_id = auth()->user()->id;
        $feedback_time = date('Y-m-d H:i:s');

        $booking = Booking::query()
            ->where(function ($query) use ($user_id) {
                $query->where('participant_user_id', $user_id);
                $query->orWhere('teacher_user_id', $user_id);
            })
            ->where(function ($query) use ($feedback_time) {
                $query->where('start_call', '<=', $feedback_time);
                $query->where('end_call', '>=', $feedback_time);
            })
            ->join('billing_addresses', 'bookings.supplier_billing_address_id', '=', 'billing_addresses.id')
            ->join('countries', 'bookings.vat_id', '=', 'countries.id')
            ->select(['bookings.*', 'billing_addresses.pays_vat', 'countries.vat_value'])
            ->orderBy('id', 'DESC')
            ->first();

        $countriesDataObject = new VATController;
        $countriesData = $countriesDataObject->index($request)->getData(true);

        $userAccountingObject = new BillingAddressApiController;
        $userAccounting = $userAccountingObject->userAccounting($request)->getData(true);

        $newCards = new PaymentMethodController;
        $newCardsData = $newCards->index($request)->getData(true);

        return view(
            'frontend.pages.video_conference',
            [
                'userAccounting' => $userAccounting['data'] ?? [],
                'countries' => $countriesData['data'] ?? [],
                'loggedUserData' => $loggedUserData['data'] ?? [],
                'walletBalance' => auth()->user()->wallet_balance ?? 0,
                'defaultCardData' => $defaultCardData['data'] ?? [],
                'booking' => $booking,
                'cards_data' => $newCardsData['data'] ?? [],
                'fromApp' => $request->has('fromApp') ? '1' : null,
            ]
        );
    }

    /**
     * The open room the user is a participant of. Decided by the room, not the booking time: rooms open a minute
     * before the booking starts, and that is when the incoming-call popup sends the user here.
     */
    private function currentCallRoom(int $userId): ?SocketRoom
    {
        return SocketRoom::query()
            ->where('state', RoomStates::ROOM_IN_PROGRESS)
            ->where('talk_end_time', '>', now())
            ->whereHas('participants', fn ($query) => $query->where('user_id', $userId))
            ->latest('id')
            ->first();
    }

    /** Minutes the join link opens before a booking starts and stays open after it ends (the 10-minute reminder). */
    private const JOIN_LINK_MARGIN_MINUTES = 10;

    /**
     * The reusable call link (rejoin after a drop): one token per participant of one booking, valid only while that
     * booking is on, give or take the margin. Never switches a session that belongs to someone else.
     */
    public function joinVideoViaToken(Request $request): RedirectResponse
    {
        $token = (string) $request->query('token', '');
        $joinToken = $token === '' ? null : BookingJoinToken::query()->where('token', $token)->first();
        $user = $joinToken?->user;

        if (! $user || ! $this->isBookingOnNow($joinToken->booking_id, $user->id)) {
            return redirect()->route('login')
                ->with('alert-danger', __('This call link has expired or is not valid. Please log in to join your call.'));
        }

        if (auth()->check() && auth()->id() !== $user->id) {
            return redirect()->route('login');
        }

        if (! auth()->check()) {
            auth()->loginUsingId($user->id); // regenerates the session id
        }

        $token = $user->createToken('Personal Access Token')->accessToken;
        session()->put('access_token', 'Bearer '.$token);

        return redirect()->route('video_conference', [
            'fromApp' => true,
        ]);
    }

    /** Is the booking paid, the user its student or teacher, and now within its call window (UTC)? */
    private function isBookingOnNow(int $bookingId, int $userId): bool
    {
        $now = now('UTC');

        return Booking::query()
            ->whereKey($bookingId)
            ->where('state', Booking::STATE['paid'])
            ->where(fn ($query) => $query->where('participant_user_id', $userId)->orWhere('teacher_user_id', $userId))
            ->where('start_call', '<=', $now->copy()->addMinutes(self::JOIN_LINK_MARGIN_MINUTES)->format('Y-m-d H:i:s'))
            ->where('end_call', '>=', $now->copy()->subMinutes(self::JOIN_LINK_MARGIN_MINUTES)->format('Y-m-d H:i:s'))
            ->exists();
    }

    public function logout(Request $request): RedirectResponse
    {
        return redirect()->route('logout-admin');
    }

    public function signup()
    {

        if (isset($_COOKIE['partner_affiliate_started']) && ! empty($_COOKIE['partner_affiliate_started'])) {

            $decodedCookie = json_decode(base64_decode($_COOKIE['partner_affiliate_started']));

            return redirect()->route('jtc2_create_profile', [

                'image' => isset($decodedCookie->requestParams->ti) ? $decodedCookie->requestParams->ti : false,
                'error_message' => isset($savePartnerData['message']) ? $savePartnerData['message'] : null,
                'pratnerData' => json_encode($decodedCookie->pratnerData),
                'savePartnerData' => base64_encode(json_encode($decodedCookie->savePartnerData)),
                'requestParams' => base64_encode(json_encode($decodedCookie->requestParams)),

            ]);
        }

        return view('frontend.pages.signup');
    }

    public function forgot_password()
    {
        return view('frontend.pages.forgot_password');
    }

    // this is used for gettig talk details when edit talk
    public function categorySubcategories(Request $request)
    {
        $talkCategoriesDataObject = new TalkCategoriesApiController;
        $talkCategoriesData = $talkCategoriesDataObject->getTalkCategories($request)->getData(true);

        return response()->json([
            'talk_categories' => $talkCategoriesData ?? [],

        ]);
    }

    public function login()
    {
        $loggedUser = auth()->user();

        if (isset($_COOKIE['partner_affiliate_started']) && ! empty($_COOKIE['partner_affiliate_started'])) {
            $decodedCookie = json_decode(base64_decode($_COOKIE['partner_affiliate_started']));

        }

        if (! empty($loggedUser)) {
            return redirect()->route('home');
        }

        return view('frontend.pages.login', ['decodedCookie' => $decodedCookie ?? null]);
    }

    public function guzzleRegister(Request $request)
    {
        if (! $this->passesRecaptcha($request)) {
            return ['success' => false, 'message' => __('CAPTCHA_FAILED')];
        }

        if ($consentError = $this->signupConsentError($request)) {
            return ['success' => false, 'message' => $consentError];
        }

        $contentObject = new AuthController;
        $content = $contentObject->register($request)->getData(true);

        if ($content['success']) {
            $this->recordSignupConsents($request);

            $message = 'User successfully registered, please verify on received email.';

            // Set Verification Message cookie, so it can be caught and displayed on frontend.
            setcookie('registrationMessage', 'Please check your mails', time() + 3000, '/account/login');

            return [
                'path' => 'login',
                'success' => true,
                'message' => $message,
            ];
        } else {
            if (! empty($content['message'])) {
                $message = $content['message'];
            } else {
                $message = 'Wrong form structure, please check and try again';
            }

            return [
                'success' => false,
                'message' => $message,
            ];
        }
    }

    /** Terms + privacy policy and the minimum age must be accepted (GDPR package, Art. 7 and 8); marketing is optional. */
    private function signupConsentError(Request $request): ?string
    {
        $validator = validator($request->all(), Gdpr::registrationRules(), [
            'gdpr_terms.accepted' => __('YOU_MUST_AGREE_TERMS'),
            'gdpr_age.accepted' => __('Please confirm that you are at least :age years old.', ['age' => app(Settings::class)->retention()['minimum_age']]),
        ]);

        return $validator->fails() ? $validator->errors()->first() : null;
    }

    /** Stores which terms/privacy versions the new user accepted. The account exists already: a failure is logged, not shown. */
    private function recordSignupConsents(Request $request): void
    {
        try {
            Gdpr::recordRegistration(\App\Models\User::where('email', $request->input('email'))->firstOrFail(), $request);
        } catch (\Throwable $exception) {
            Log::error('Signup consents could not be recorded: '.$exception->getMessage());
        }
    }

    /**
     * Verifies the signup reCAPTCHA token with Google. Fails closed: without configured keys nobody can register.
     * Works for v2 keys (success only) and v3 keys (success plus a 0..1 score).
     */
    private function passesRecaptcha(Request $request): bool
    {
        $secret = config('services.google.recaptcha_secret');

        if (! config('services.google.recaptcha_sitekey') || ! $secret) {
            Log::error('Signup refused: GOOGLE_RECAPTCHA_SITE_KEY / GOOGLE_RECAPTCHA_SECRET_KEY are not set');

            return false;
        }

        $token = $request->input('g-recaptcha-response');

        if (! is_string($token) || $token === '') {
            return false;
        }

        try {
            $result = Http::asForm()->timeout(10)
                ->post('https://www.google.com/recaptcha/api/siteverify', ['secret' => $secret, 'response' => $token, 'remoteip' => $request->ip()])
                ->json();
        } catch (\Exception $e) {
            Log::error('reCAPTCHA verification request failed: '.$e->getMessage());

            return false;
        }

        $passed = ! empty($result['success']) && (! isset($result['score']) || $result['score'] >= 0.5);

        if (! $passed) {
            Log::warning('reCAPTCHA rejected a signup', ['result' => $result]);
        }

        return $passed;
    }

    public function forgotPassword(Request $request)
    {
        $request->merge([
            'lang' => strtolower(App::getLocale()),
            'email' => $request->input('email'),
        ]);

        $contentObject = new AuthController;
        $content = $contentObject->sendResetLinkEmail($request)->getData(true);

        return [
            'path' => route('login'),
            'success' => true,
            'message' => __('RESET_PASSWORD_RESPONSE'),
        ];

        /* $content = Http::post(config('app.appBackendServerUrl', '').'/forgot-password', [
            'lang'      => strtolower(App::getLocale()),
            'email'     => $request->input('email')
        ]); */

        if (! isset($content) && empty($content)) {
            throw new NotFoundHttpException;
        }

        if ($content['success'] ?? false) {
            // Session::flash('alert-success', 'Successfully requested new password.');

            // return redirect()->route('login');
            return [
                'path' => route('login'),
                'success' => true,
                'message' => 'Successfully requested new password. Mail has been send to your email account.',
            ];
        } else {
            if (! empty($content['message'])) {
                $message = $content['message'] ? 'Successfully requested new password. Mail has been send to your email account.' : 'Successfully requested new password. Mail has been send to your email account.';
            } else {
                $message = 'Successfully requested new password. Mail has been send to your email account.';
            }

            // Session::flash('alert-danger', $message);
            // return redirect()->back();
            return [
                'success' => false,
                'message' => $message,
            ];
        }
    }

    // used for adding stripe cards
    public function addStripeCard(Request $request)
    {

        $request->merge(['user_id' => auth()->user()->id]);

        $userCardsObject = new CreditCardController;
        $userCards = $userCardsObject->cardList($request)->getData(true);

        return [
            'html' => view('frontend.partials.pages.settings.cardpopup', [
                'user_cards' => $userCards ?? [],
            ])->render(),
        ];
    }
}

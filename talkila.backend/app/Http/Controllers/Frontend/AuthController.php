<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\Handler;
use App\Http\Controllers\Api\V1\Auth\AuthController as ApiAuthController;
use App\Http\Controllers\Controller;
use App\Models\VerifiedSocialProviders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{

    public function socials(Request $request)
    {
        if ($request->has('social')) {
            if ($request->get('social') === 'facebook') {
                session()->put('facebookSettingsVerify', 1);
                return redirect('https://www.facebook.com/v15.0/dialog/oauth?client_id=' . config('services.facebook.client_id') . '&redirect_uri=' . config('services.facebook.redirect_url_2') . '&state=%22{st=state123abc,ds=123456789}%22&response_type=code');
            } else {
                if ($request->get('social') === 'twitter') {
                    session()->put('twitterSettingsVerify', 1);

                    return redirect('https://twitter.com/i/oauth2/authorize?response_type=code&client_id=' . config('services.twitter.client_id_oauth2') . '&redirect_uri=' . config('services.twitter.redirect') . '&state=state&scope=tweet.read%20users.read&code_challenge_method=plain&code_challenge=challenge&response_type=code');
                } else {
                    if ($request->get('social') === 'instagram') {
                        session()->put('instagramVerification', 1);
                        return redirect('https://api.instagram.com/oauth/authorize?client_id=' . config('services.instagram.client_id') . '&redirect_uri=' . config('services.instagram.redirect') . '&scope=user_profile,user_media&response_type=code');
                    } else {
                        if ($request->get('social') === 'linkedin') {
                            session()->put('linkedinVerification', 1);
                            return redirect('https://www.linkedin.com/oauth/v2/authorization?response_type=code&client_id=' . config('services.linkedin.client_id') . '&scope=r_liteprofile%20r_emailaddress&redirect_uri=' . config('services.linkedin.redirect') . '&state=DCEeFWf45A53sdfKef424');
                        }
                    }
                }
            }
        }
    }

    public function addSocialVerification(Request $request)
    {
        Log::notice("\n\n" . '::SettingsCongroller::addSocialVerification::$request');
        Log::notice($request->all());

        try {
            $user = $request->user();

            if (empty($user)) {
                $response = response()->error('There is no user with that id');

                Log::notice("\n\n" . '::SettingsCongroller::addSocialVerification::$response');
                Log::notice($response);

                return $response;
            }

            $user->verifiedSocialProviders()->updateOrCreate([
                'social_id' => $request->get('social_id'),
                'user_id'   => $user->id,
            ], [

                'social_providers' => $request->get('social_providers'),
                'social_id'        => $request->get('social_id'),
                'social_username'  => $request->get('social_username'),
                'updated_at'       => now(),
            ]);

            $response = response()->success(__('SUCCESSFULLY_VERIFIED_SOCIAL'));

            Log::notice("\n\n" . '::CountriesApiController::index::$response');
            Log::notice($response);

            return $response;
        } catch (\Exception $exception) {
            \DB::rollBack();
            \Log::notice(self::class . '::' . __FUNCTION__ . ' (ERROR)::');

            app(Handler::class)->report($exception, Handler::PRIORITY['HIGH'], 77101, self::class, __FUNCTION__);
            \Session::flash('error', 'Something went wrong while adding item to verifiedSocialProviders; please check log.');

            return response()->error(__('SOMETHING_WENT_WRONG'));
        }
    }

    public function deleteSocialVerification(Request $request)
    {
        Log::notice("\n\n" . '::SettingsCongroller::deleteSocialVerification::$request');
        Log::notice($request->all());

        try {
            $user = $request->user();

            if (empty($user)) {
                $response = response()->error(__('NO_USER'));

                Log::notice("\n\n" . '::SettingsController::addSocialVerification::$response');
                Log::notice($response);

                return $response;
            }

            if ($request->has('socialVerifyId')) {
                VerifiedSocialProviders::find($request->get('socialVerifyId'))->delete();
                $response = response()->success(__('SUCCESSFULLY_DELETED_SOCIAL'));

                Log::notice("\n\n" . '::CountriesApiController::index::$response');
                Log::notice($response);

                return $response;
            } else {
                $response = response()->error(__('ATTRIBUTE_REQUIRED', ['attribute' => 'Verify ID']));

                Log::notice("\n\n" . '::SettingsController::addSocialVerification::$response');
                Log::notice($response);

                return $response;
            }
        } catch (\Exception $exception) {
            \DB::rollBack();
            \Log::notice(self::class . '::' . __FUNCTION__ . ' (ERROR)::');

            app(Handler::class)->report($exception, Handler::PRIORITY['HIGH'], 77102, self::class, __FUNCTION__);
            \Session::flash('error', 'Something went wrong while adding item to deleteSocialVerification; please check log.');

            return response()->error(__('SOMETHING_WENT_WRONG'));
        }
    }

    public function getSocialVerification()
    {
    }

    public function verifyFacebook()
    {
        session()->put('timezone_offset', request()->input('timezone_offset'));
        session()->put('email', request()->input('email'));

        return Socialite::driver('facebook')->redirect();
    }

    public function verifyInstagram()
    {
        return Socialite::driver('instagram')->redirect();
    }

    public function verifyLinkedin()
    {
        return Socialite::driver('linkedin')->redirect();
    }

    public function redirectToGoogle()
    {
        $this->rememberSocialLoginContext();

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        return $this->handleSocialCallback($request, 'google');
    }

    public function redirectToFacebook()
    {
        $this->rememberSocialLoginContext();

        return Socialite::driver('facebook')->redirect();
    }

    public function handleFacebookCallback(Request $request)
    {
        return $this->handleSocialCallback($request, 'facebook');
    }

    /** Every provider except Google/Facebook; the route only accepts providers listed in routes/auth.php. */
    public function redirectToProvider(string $provider)
    {
        $this->rememberSocialLoginContext();

        return ApiAuthController::socialiteDriver($provider)->redirect();
    }

    public function handleProviderCallback(Request $request, string $provider)
    {
        return $this->handleSocialCallback($request, $provider);
    }

    /** Kept in the session so the callback can use them after the round trip to the provider. */
    private function rememberSocialLoginContext(): void
    {
        session()->put('timezone_offset', request()->input('timezone_offset'));
        session()->put('email', request()->input('email'));
    }

    /**
     * Shared social login callback: find or create the user (API logic, run in this request so it also logs the
     * browser session in), keep the API token in the session, land on /courses.
     */
    private function handleSocialCallback(Request $request, string $driver)
    {
        // A logged-in user who started "Confirm my identity" comes back through this same callback address.
        $identityNetwork = session('identity_confirm');

        if (auth()->check() && is_string($identityNetwork) && (IdentityController::PROVIDERS[$identityNetwork] ?? null) === $driver) {
            session()->forget('identity_confirm');

            return app(IdentityController::class)->finish($request, $identityNetwork);
        }

        $providerName = ucfirst($driver);

        try {
            $request->merge(['accessToken' => ApiAuthController::socialiteDriver($driver)->user()->token]);

            // Meta has no Instagram login of its own for new apps: "instagram" is its business login, which must come
            // with an Instagram professional account linked to one of the person's Pages.
            if ($driver === 'instagram' && IdentityController::instagramAccounts((string) $request->input('accessToken')) === []) {
                Session::flash('alert-danger', __('INSTAGRAM_NOT_LINKED'));

                return redirect()->route('login');
            }

            $result = (new ApiAuthController())->loginWithSocialite($request, $driver)->getData(true);

            if (empty($result['success'])) {
                Log::warning("{$providerName} login rejected: " . ($result['message'] ?? 'no message'));
                Session::flash('alert-danger', $result['message'] ?? "{$providerName} login failed, please try again.");

                return redirect()->route('login');
            }

            // loginWithSocialite() already stored session('access_token') as "Bearer <token>", same as e-mail login.
            // Don't overwrite it with the raw token: the frontend JS sends that value as the Authorization header as-is.
            session()->regenerate();

            return redirect()->route('courses');
        } catch (\Exception $e) {
            return $this->socialLoginFailed($driver, $e);
        }
    }

    /** Never redirect back to the provider on failure: a persistent error would loop forever. */
    private function socialLoginFailed(string $driver, \Exception $e)
    {
        $providerName = ucfirst($driver);

        Log::error("{$providerName} login callback failed: " . $e->getMessage(), ['exception' => $e]);
        Session::flash('alert-danger', "{$providerName} login failed, please try again.");

        return redirect()->route('login');
    }

    public function handleGoogleCalendarCallback(Request $request)
    {
        return $this->finishCalendarCallback($request, 'google');
    }

    public function handleMicrosoftCalendarCallback(Request $request)
    {
        $state = session()->pull('calendar_oauth_state');

        // Without this an attacker could make a logged-in victim connect the attacker's calendar.
        if (! is_string($state) || ! hash_equals($state, (string) $request->query('state'))) {
            Log::warning('Outlook calendar callback with a missing or wrong state');

            return redirect('/settings/profile')->with('alert-danger', 'Access denied.');
        }

        return $this->finishCalendarCallback($request, 'outlook');
    }

    /** Hands the code to the page the user started from; that page calls CalendarController::connect(). */
    private function finishCalendarCallback(Request $request, string $provider)
    {
        if($request->has('error')) {
            return redirect('/settings/profile')->with('alert-danger', 'Access denied.');
        }

        if ($request->has('code')) {
            if (session()->get('addCalendarFromJtc') === 1) {
                return redirect()->route('jtc_set_availability', [
                    'code'     => $request->input('code'),
                    'provider' => $provider,
                ]);
            } else {
                if (session()->get('addCalendarFromHome') === 1) {
                    return redirect()->route('home', [
                        'code'     => $request->input('code'),
                        'provider' => $provider,
                    ]);
                } else {
                    return redirect()->route('settings_profile', [
                        'code'     => $request->input('code'),
                        'provider' => $provider,
                    ]);
                }
            }
        }
    }
}

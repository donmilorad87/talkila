<?php

namespace App\Http\Middleware;

use BlazingSun\Gdpr\Facades\Gdpr;
use Closure;
use Log;
use Str;

/**
 * Class SetLocale
 */
class SetLocale
{
    /**
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $language = Str::lower(
            ($request->input('hl') ?: $request->header('Application-Language'))
                ?: (session('language') ?: ($request->cookie('activeLang') ?? $_COOKIE['activeLang'] ?? null))
        );

        $hasErrors = empty($language);

        if ($hasErrors) {
            Log::notice('::Middleware::SetLocale::$parameters', [
                'Application-Language' => $request->header('Application-Language'),
                'Is-Mobile-App' => $request->header('Is-Mobile-App'),
                'hl' => $request->input('hl'),
                'session' => session('language'),
                'cookie' => $_COOKIE['activeLang'] ?? null,
            ]);

            $language = 'de';
        }

        // Only a site language (config/menu_languages.php) may reach the locale, the cookie and last_language.
        if (! array_key_exists($language, config('menu_languages.menuLanguages'))) {
            $language = 'de';
        }

        session()->put('language', $language);
        app()->setLocale($language);

        if ($request->user()) {
            $request->user()->update([
                'last_language' => $language,
            ]);

            if ($hasErrors) {
                Log::error("User ID {$request->user()->id} app language was manually set to German (de).");
            }
        }

        // Page scripts read it (necessary); kept 30 days only with consent to "Remember my language" (config/gdpr.php).
        $expires = Gdpr::consent()->has('language') ? time() + (24 * 3600 * 30) : 0;
        setcookie('activeLang', $language, $expires, '/');

        return $next($request);
    }
}

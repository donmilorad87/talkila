<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;

/**
 * Class VerificationMiddleware
 */
class VerificationMiddleware
{
    /**
     * @return RedirectResponse|mixed
     */
    public function handle($request, Closure $next)
    {
        if (auth()->check()) {
            if (! auth()->user()->verified) {
                auth()->logout();

                return redirect()->route('login')->with('message', trans('global.verifyYourEmail'));
            }
        }

        return $next($request);
    }
}

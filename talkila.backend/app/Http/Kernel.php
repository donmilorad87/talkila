<?php

namespace App\Http;

use App\Http\Middleware\AdminUser;
use App\Http\Middleware\AffiliateUser;
use App\Http\Middleware\ApprovalMiddleware;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\AuthenticatePartner;
use App\Http\Middleware\AuthGates;
use App\Http\Middleware\CheckForMaintenanceMode;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\OAuthTokenIsValid;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SetRedirectIntent;
use App\Http\Middleware\TeacherStudentUser;
use App\Http\Middleware\TrimStrings;
use App\Http\Middleware\TrustProxies;
use App\Http\Middleware\ValidateRole;
use App\Http\Middleware\ValidateTimezone;
use App\Http\Middleware\ValidationJTC;
use App\Http\Middleware\VerificationMiddleware;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class Kernel extends HttpKernel
{
    protected $middleware = [
        TrustProxies::class,
        CheckForMaintenanceMode::class,
        HandleCors::class,
        ValidatePostSize::class,
        TrimStrings::class,
        ConvertEmptyStringsToNull::class,
    ];

    protected $middlewareGroups = [
        'api' => [
            'bindings',
            AuthGates::class,
            ValidateTimezone::class,
            // 'throttle:60,1',
        ],
        'web' => [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            SetRedirectIntent::class,
            ShareErrorsFromSession::class,
            VerifyCsrfToken::class,
            SubstituteBindings::class,
            AuthGates::class,
            SetLocale::class,
            ApprovalMiddleware::class,
            VerificationMiddleware::class,
        ],
    ];

    protected $routeMiddleware = [
        'auth' => Authenticate::class,
        'auth.basic' => AuthenticateWithBasicAuth::class,
        'auth.partner' => AuthenticatePartner::class,
        'bindings' => SubstituteBindings::class,
        'cache.headers' => SetCacheHeaders::class,
        'can' => Authorize::class,
        'guest' => RedirectIfAuthenticated::class,
        'signed' => ValidateSignature::class,
        'throttle' => ThrottleRequests::class,
        'password.confirm' => RequirePassword::class,
        'oauth' => OAuthTokenIsValid::class,
        'validationJTC' => ValidationJTC::class,
        'roleAdmin' => AdminUser::class,
        'roleUser' => TeacherStudentUser::class,
        'roleAffiliate' => AffiliateUser::class,
        'role' => ValidateRole::class,
    ];
}

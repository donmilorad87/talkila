<?php

use App\Gdpr\AccountSource;
use App\Gdpr\ActivitySource;
use App\Gdpr\BookingsSource;
use App\Gdpr\DeactivateAccount;
use App\Gdpr\PaymentsSource;
use App\Gdpr\ProfileDetailsSource;
use App\Gdpr\ProfileSource;
use App\Gdpr\TeachingSource;

// Only Talkila's GDPR bridge and overrides; every other key comes from the package (blazingsun/laravel-gdpr
// config/gdpr.php). Top-level keys set here replace the package's whole key (Laravel merges one level deep).
return [
    // Export groups + erasure steps, in this order; the account row itself goes last (account_deleter).
    'sources' => [
        ProfileSource::class,
        ProfileDetailsSource::class,
        ActivitySource::class,
        TeachingSource::class,
        BookingsSource::class,
        PaymentsSource::class,
        AccountSource::class,
    ],

    // User::deactivate(): anonymise + soft delete, so bookings and payments stay (anonymised) for accounting.
    'account_deleter' => DeactivateAccount::class,

    // Package pages (policies, privacy area, admin GDPR) render inside the site's frontend layout.
    'layout' => [
        'view' => 'frontend.layouts.frontendlayout',
        'section' => 'content',
        'title_section' => 'title',
    ],

    'routes' => [
        'enabled' => true,
        'user_prefix' => 'privacy',
        'user_middleware' => ['web', 'auth'],
        'guest_prefix' => 'privacy-request',
        'guest_middleware' => ['web'],
        // Old /legal/{privacy-policy|terms-of-use|terms-and-conditions|agb} addresses 301 here (routes/web.php).
        'policy_prefix' => 'legal',
        // Talkila's admin area lives under admin/…; there is no "verified" middleware alias in this app.
        'admin_prefix' => 'admin/gdpr',
        'admin_middleware' => ['web', 'auth', 'can:admin'],
        'consent_path' => 'gdpr/consent',
    ],

    // Every cookie, storage key and third party Talkila uses (cookie declaration + blocking rules).
    // "block": URL fragments; a necessary service's fragments are never held back, any other's wait for consent.
    'builtin_services' => [
        ['key' => 'consent', 'name' => 'Cookie consent', 'category' => 'necessary', 'provider' => 'Talkila', 'purpose' => 'Remembers your cookie choices and proves them.', 'duration' => 'Up to 180 days', 'cookies' => 'gdpr_consent', 'block' => ''],
        ['key' => 'session', 'name' => 'Sign-in session', 'category' => 'necessary', 'provider' => 'Talkila', 'purpose' => 'Keeps you signed in and protects forms against forgery.', 'duration' => 'Session', 'cookies' => '{session},XSRF-TOKEN,remember_web_*', 'block' => ''],
        ['key' => 'booking', 'name' => 'Booking in progress', 'category' => 'necessary', 'provider' => 'Talkila', 'purpose' => 'Carries the talk and time slot you picked through booking and payment (cookie and browser storage "bookingObj").', 'duration' => '15 minutes', 'cookies' => 'bookingObj,bookingObjHelp', 'block' => ''],
        ['key' => 'signup', 'name' => 'Sign-up steps', 'category' => 'necessary', 'provider' => 'Talkila', 'purpose' => 'Carries a partner invitation and short notices through sign-up and login.', 'duration' => 'Up to 30 days', 'cookies' => 'partner_affiliate_started,jtc2redirect,registrationMessage,verificationMessage', 'block' => ''],
        // The page scripts read activeLang and the app_* lists (talk and profile forms): needed for the service itself.
        ['key' => 'current_language', 'name' => 'Current language', 'category' => 'necessary', 'provider' => 'Talkila', 'purpose' => 'Tells the page scripts which language you use (cookie "activeLang"). It ends with the browser session unless you allow "Remember my language".', 'duration' => 'Browser session', 'cookies' => 'activeLang', 'block' => ''],
        ['key' => 'app_data', 'name' => 'App data', 'category' => 'necessary', 'provider' => 'Talkila', 'purpose' => 'Signed-in users: the language and talk category lists the forms need, kept in browser storage (app_languages_*, app_talk_categories_*). No personal data.', 'duration' => 'Until you sign out or clear the browser', 'cookies' => '', 'block' => ''],
        ['key' => 'recaptcha', 'name' => 'Google reCAPTCHA', 'category' => 'necessary', 'provider' => 'Google Ireland Ltd.', 'purpose' => 'Protects sign-up against bots (security). Loaded only on the sign-up page.', 'duration' => 'Up to 6 months', 'cookies' => '_GRECAPTCHA', 'block' => 'google.com/recaptcha gstatic.com/recaptcha recaptcha.net'],
        ['key' => 'payments', 'name' => 'Payment providers', 'category' => 'necessary', 'provider' => 'PayPal (Europe) S.à r.l., Adyen N.V., Stripe Payments Europe Ltd.', 'purpose' => 'Card and PayPal payments for the talks you book. Loaded only on payment pages.', 'duration' => 'Set by the provider', 'cookies' => '', 'block' => 'paypal.com paypalobjects.com adyen.com js.stripe.com'],
        ['key' => 'calls', 'name' => 'Video and voice calls', 'category' => 'necessary', 'provider' => 'Pusher Ltd., Twilio Inc.', 'purpose' => 'Connects your booked calls and delivers live call events.', 'duration' => 'Session', 'cookies' => '', 'block' => 'pusher.com twilio.com'],
        ['key' => 'dashboard_libraries', 'name' => 'Dashboard libraries', 'category' => 'necessary', 'provider' => 'Cloudflare, jsDelivr, unpkg, DataTables, Bootstrap CDN, CKEditor, Google', 'purpose' => 'Tables, charts and editors of the admin and affiliate dashboards (staff and affiliates only).', 'duration' => 'No cookies', 'cookies' => '', 'block' => 'cdnjs.cloudflare.com cdn.jsdelivr.net unpkg.com cdn.datatables.net bootstrapcdn.com cdn.rawgit.com cdn.ckeditor.com apis.google.com/js/platform.js'],
        ['key' => 'language', 'name' => 'Remember my language', 'category' => 'preferences', 'provider' => 'Talkila', 'purpose' => 'Keeps the language cookie (activeLang) for 30 days, so your next visit opens in your language.', 'duration' => '30 days', 'cookies' => '', 'block' => ''],
        ['key' => 'promotion', 'name' => 'Promotion notice', 'category' => 'preferences', 'provider' => 'Talkila', 'purpose' => 'Remembers that you have seen the promotion notice.', 'duration' => '30 months', 'cookies' => 'promotionShow', 'block' => ''],
        ['key' => 'google_analytics', 'name' => 'Google Analytics', 'category' => 'statistics', 'provider' => 'Google Ireland Ltd.', 'purpose' => 'Counts visits and shows how the site is used (IP anonymised).', 'duration' => 'Up to 2 years', 'cookies' => '_ga,_ga_*,_gid,_gat*', 'block' => 'googletagmanager.com/gtag/js google-analytics.com'],
        ['key' => 'google_tag_manager', 'name' => 'Google Tag Manager', 'category' => 'marketing', 'provider' => 'Google Ireland Ltd.', 'purpose' => 'Loads marketing and measurement tags configured by Talkila.', 'duration' => 'Up to 2 years', 'cookies' => '_gcl_*,_ga,_ga_*', 'block' => 'googletagmanager.com/gtm.js googletagmanager.com/ns.html'],
        ['key' => 'affiliate', 'name' => 'Affiliate referral', 'category' => 'marketing', 'provider' => 'Talkila', 'purpose' => 'Remembers which affiliate partner sent you, so they are credited when you sign up.', 'duration' => '30 days', 'cookies' => 'affiliateRefereeHash', 'block' => ''],
    ],
];

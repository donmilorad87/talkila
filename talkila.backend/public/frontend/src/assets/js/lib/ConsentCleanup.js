/**
 * Consent housekeeping the GDPR package (blazingsun/laravel-gdpr) cannot do by itself:
 *  - the affiliate referral cookie is written on several paths (HomeController::affiliateRefereeHash), but the package
 *    deletes withdrawn cookies on path "/" only: here it is deleted on every path while "affiliate" is not allowed;
 *  - the cookies of Talkila's old cookie notice (allow_cookies, helpCookieObject) are deleted for good.
 * Runs at start-up and on every "gdpr:consent" event (a withdrawal reloads the page, so start-up covers it too).
 */
const OLD_NOTICE_COOKIES = ['allow_cookies', 'helpCookieObject']
const AFFILIATE_COOKIE = 'affiliateRefereeHash'
const AFFILIATE_PATHS = ['/', '/lp', '/account/signup', '/account/login', '/login/facebook/callback', '/login/google/callback']

export class ConsentCleanup {
    /** @param consent window.gdprConsent ({ has(key) }), or null when the banner is not on the page */
    constructor(doc = document, consent = window.gdprConsent ?? null) {
        this.document = doc
        this.consent = consent
        doc.addEventListener('gdpr:consent', () => this.run())
        this.run()
    }

    run() {
        for (const name of OLD_NOTICE_COOKIES) {
            this.expire(name, '/')
        }
        if (this.consent && this.consent.has('affiliate') !== true) {
            for (const path of AFFILIATE_PATHS) {
                this.expire(AFFILIATE_COOKIE, path)
            }
        }
    }

    expire(name, path) {
        this.document.cookie = `${name}=; path=${path}; max-age=0`
    }
}

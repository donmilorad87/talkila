{{-- Measurement ID comes from Admin → Site settings (validated as G-XXXX); nothing loads when it is empty.
     Inert (type="text/plain") until the visitor allows "Google Analytics" in the cookie banner. --}}
@if ($googleAnalyticsId = \App\Models\SiteSetting::get('google_analytics_id'))
<!-- Google Analytics -->
<script type="text/plain" data-gdpr-consent="google_analytics" data-gdpr-src="https://www.googletagmanager.com/gtag/js?id={{ $googleAnalyticsId }}" async></script>
<script type="text/plain" data-gdpr-consent="google_analytics">
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', @json($googleAnalyticsId), { anonymize_ip: true });
</script>
<!-- End Google Analytics -->
@endif

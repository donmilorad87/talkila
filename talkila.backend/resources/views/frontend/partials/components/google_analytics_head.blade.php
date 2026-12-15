{{-- Measurement ID comes from Admin → Site settings (validated as G-XXXX); nothing loads when it is empty. --}}
@if ($googleAnalyticsId = \App\Models\SiteSetting::get('google_analytics_id'))
<!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $googleAnalyticsId }}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', @json($googleAnalyticsId), { anonymize_ip: true });
</script>
<!-- End Google Analytics -->
@endif

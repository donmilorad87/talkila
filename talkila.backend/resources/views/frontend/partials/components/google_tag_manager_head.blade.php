{{-- Container ID comes from Admin → Site settings (validated as GTM-XXXX); nothing loads when it is empty.
     Inert (type="text/plain") until the visitor allows "Google Tag Manager" in the cookie banner. --}}
@if ($googleTagManagerId = \App\Models\SiteSetting::get('google_tag_manager_id'))
<!-- Google Tag Manager -->
<script type="text/plain" data-gdpr-consent="google_tag_manager">
    (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
        new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
        j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
        'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer',@json($googleTagManagerId));
</script>
<!-- End Google Tag Manager -->
@endif

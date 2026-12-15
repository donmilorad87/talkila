<div class="popupBase" id="profile-video-popup" data-opened="0">
    <div class="popuper ppB">
        <div class="grid-x">
            <input type="hidden" id="profile-video-embed" value='<iframe width="420" height="315" src="{{ str_replace('watch?v=', 'embed/', $userData['youtube_video']) }}" frameborder="0" allowfullscreen></iframe>'>
            <div class="inner-video">
                <h5>{{ __('VIDEO') }}</h5>
                <div class="inner-video-flex" id="profile-video-container">

                </div>
            </div>

        </div>
        <span class="closinger">×</span>
    </div>
</div>

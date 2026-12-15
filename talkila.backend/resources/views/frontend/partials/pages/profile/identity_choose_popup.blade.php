{{-- Opens by itself after the network reported several accounts (profile and pages): the owner ticks what to show. LinkedIn asks for the address instead. --}}
@php($pendingIdentity = session('identity_choices'))
<div class="popupBase" id="identity-choose-popup" data-opened="0" role="dialog" aria-label="{{ __('IDENTITY_CHOOSE_HEADLINE') }}">
    <div class="popuper ppR popupBackgroundGray">
        <div class="step-heading-wrap mt52 popupWhiteRounded">
            @include('frontend.partials.pages.jtc.mobile-steps-navigation-3', [
                'page_title' => __('IDENTITY_CHOOSE_HEADLINE'),
                'page_back_link' => '/jtc/welcome',
                'save_button' => '0',
                'back_popup' => 'identity-choose-popup',
                'saveButtonText' => 'saveButtonText',
            ])

            <form method="POST" action="{{ route('identity_choose') }}">
                @csrf
                @if ($pendingIdentity['provider'] === 'linkedin')
                    <p class="subTitle">{{ __('IDENTITY_LINKEDIN_URL_TEXT', ['name' => $pendingIdentity['accounts'][0]['name']]) }}</p>
                    <div class="group">
                        <input type="url" name="profile_url" aria-label="{{ __('IDENTITY_LINKEDIN_URL') }}" placeholder="https://www.linkedin.com/in/…" pattern="https://.*linkedin\.com/in/.+">
                        <span class="bar"></span>
                    </div>
                @else
                    <fieldset class="identity__choices mb16">
                        <legend class="subTitle">{{ __('IDENTITY_CHOOSE_TEXT') }}</legend>
                        @foreach ($pendingIdentity['accounts'] as $position => $account)
                            <label class="identity__choice">
                                <input type="checkbox" name="choices[]" value="{{ $position }}" @checked($position === 0)>
                                <span><b>{{ $account['name'] }}</b><br>{{ $account['url'] }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endif
                <button type="submit" class="btn redbutton w-100 mb16"><span class="buttonText">{{ __('CONFIRM_MY_IDENTITY') }}</span></button>
                <button type="submit" name="cancel" value="1" class="identity__remove-button">{{ __('CANCEL') }}</button>
            </form>
        </div>

        <span class="closeSpanPopup dn">×</span>
    </div>
</div>
<span class="cp dn" id="identity-choose-trigger" data-popup="identity-choose-popup" aria-hidden="true"></span>
<script>
    // The popup code binds its click handlers on load; open this popup right after that.
    window.addEventListener('load', function () {
        setTimeout(function () { document.getElementById('identity-choose-trigger').click(); }, 300);
    });
</script>

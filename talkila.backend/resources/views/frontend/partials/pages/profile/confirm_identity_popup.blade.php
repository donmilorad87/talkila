{{-- Owner's popup: sign in to a network to confirm it, or remove one already confirmed. --}}
@php($confirmedNetworks = ($verifiedSocials ?? collect())->groupBy('social_providers')->map(fn ($socials) => $socials->pluck('social_username')->implode(', ')))
<div class="popupBase" id="confirm-identity-popup" data-opened="0" role="dialog" aria-label="{{ __('CONFIRM_MY_IDENTITY') }}">
    <div class="popuper ppR popupBackgroundGray">
        <div class="step-heading-wrap mt52 popupWhiteRounded">
            @include('frontend.partials.pages.jtc.mobile-steps-navigation-3', [
                'page_title' => __('CONFIRM_MY_IDENTITY'),
                'page_back_link' => '/jtc/welcome',
                'save_button' => '0',
                'back_popup' => 'confirm-identity-popup',
                'saveButtonText' => 'saveButtonText',
            ])

            <p class="subTitle">{{ __('CONFIRM_IDENTITY_TEXT') }}</p>

            @foreach (\App\Http\Controllers\Frontend\IdentityController::NETWORKS as $network => $networkLabel)
                @continue(! \App\Http\Controllers\Frontend\IdentityController::isOffered($network))
                @php($confirmedName = $confirmedNetworks[\App\Http\Controllers\Frontend\IdentityController::NETWORK_IDS[$network]] ?? null)
                <a class="btn btn--{{ $network }} df jcc aic w-100 mb16" href="{{ route('identity_start', ['provider' => $network]) }}">
                    <p class="df aic jcc m0">
                        @include("frontend.partials.svg.icons.{$network}-white")
                        <span class="buttonText">{{ $confirmedName ?? $networkLabel }}</span>
                        @includeWhen($confirmedName !== null, 'frontend.partials.components.calendar_connected')
                    </p>
                </a>
                @if ($confirmedName !== null)
                    <form class="identity__remove mb16" method="POST" action="{{ route('identity_remove', ['provider' => $network]) }}">
                        @csrf
                        <button type="submit" class="identity__remove-button">{{ __('REMOVE') }} {{ $networkLabel }}</button>
                    </form>
                @endif
            @endforeach
        </div>

        <span class="closeSpanPopup dn">×</span>
    </div>
</div>

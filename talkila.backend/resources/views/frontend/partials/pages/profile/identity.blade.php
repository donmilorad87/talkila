{{-- Social accounts the profile owner confirmed by signing in to them; the owner also gets the button to add more. --}}
@php($identityNetworks = array_flip(\App\Http\Controllers\Frontend\IdentityController::NETWORK_IDS))
@php($identityGroups = ($verifiedSocials ?? collect())->filter(fn ($social) => isset($identityNetworks[$social->social_providers]))->groupBy('social_providers'))
<div class="identity w-100">
    @if ($identityGroups->isNotEmpty())
        <ul class="identity__list" aria-label="{{ __('IDENTITY_CONFIRMED_NETWORKS') }}">
            @foreach ($identityGroups as $networkId => $socials)
                @php($network = $identityNetworks[$networkId])
                @php($networkLabel = \App\Http\Controllers\Frontend\IdentityController::NETWORKS[$network])
                <li>
                    @if ($socials->count() === 1)
                        <a class="identity__link btn--{{ $network }}" href="{{ $socials[0]->profile_url }}" target="_blank" rel="noopener noreferrer nofollow"
                            aria-label="{{ $networkLabel }}: {{ $socials[0]->social_username }}" title="{{ $socials[0]->social_username }}">
                            @include("frontend.partials.svg.icons.{$network}-white")
                        </a>
                    @else
                        {{-- Profile and pages on the same network: the icon opens a list of them. --}}
                        <details class="identity__menu">
                            <summary class="identity__link btn--{{ $network }}" aria-label="{{ $networkLabel }} ({{ $socials->count() }})" title="{{ $networkLabel }}">
                                @include("frontend.partials.svg.icons.{$network}-white")
                            </summary>
                            <ul class="identity__menu-list">
                                @foreach ($socials as $social)
                                    <li><a href="{{ $social->profile_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $social->social_username }}</a></li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if (auth()->id() === ($userData['id'] ?? null))
        <button type="button" class="identity__button btn hollow w-100 cp" data-popup="confirm-identity-popup">{{ __('CONFIRM_MY_IDENTITY') }}</button>
    @endif
</div>

{{-- Instagram (Meta business app) / GitHub / LinkedIn / Microsoft / X / Yahoo buttons for the login and signup pages; a provider without credentials is not offered. --}}
@foreach (['instagram' => ['Instagram', 'instagram'], 'github' => ['GitHub', 'github'], 'linkedin' => ['LinkedIn', 'linkedin-openid'], 'microsoft' => ['Microsoft', 'microsoft'], 'x' => ['X', 'x'], 'yahoo' => ['Yahoo', 'yahoo']] as $provider => [$providerLabel, $service])
    @if (config("services.{$service}.client_id"))
        <div class="medium-12 small-12">
            <div>
                <a class="btn btn--{{ $provider }} df jcc aic w-100 mb16" href="{{ url("auth/{$provider}") }}">
                    <p class="df aic jcc m0">
                        @include("frontend.partials.svg.icons.{$provider}-white")
                        <span class="buttonText">
                            {{ empty($signUp) ? __('LOGIN_WITH') . ' ' . $providerLabel : __('SIGN_UP_WITH_' . strtoupper($provider)) }}
                        </span>
                    </p>
                </a>
            </div>
        </div>
    @endif
@endforeach

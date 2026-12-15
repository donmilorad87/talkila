{{-- Home: the site's default FAQ. Profile: that user's own FAQ ($faqs), which its owner edits in Settings → My FAQ. --}}
@php
    $isProfile = Route::current()->getName() == 'profile' && isset($faqs);
    $isOwner   = $isProfile && auth()->check() && auth()->id() === ($userData['id'] ?? null);
@endphp
@if (!$isProfile || $isOwner || $faqs->isNotEmpty())
    <section class="accounts-content bwhite" id="faqSelection">
        <div class="grid-container">
            <div>
                <h2 class="heading-title-fq show-for-small-only text-center tac mt3rem">{{ __('FAQ_HEADLINE_MOBILE') }}</h2>
                @if (Route::current()->getName() == 'home')
                    <h2 class="heading-title-fq show-for-medium tac pt4rem">{{ __('FAQ_HEADLINE') }}</h2>
                @elseif (Route::current()->getName() == 'profile')
                    <h2 class="heading-title-fq show-for-medium tac pt4rem">{{ __('FAQ_PROFILE_HEADLINE') }}</h2>
                @endif
                <br />
            </div>
            <div itemscope itemtype="https://schema.org/FAQPage">
                @if ($isProfile)
                    @foreach ($faqs as $i => $faq)
                        @include('frontend.partials.components.accordion-item', [
                            'i' => $i,
                            'question' => $faq->question,
                            'answer' => $faq->answer,
                        ])
                    @endforeach
                @else
                    @for ($i = 0; $i < 6; $i++)
                        @include('frontend.partials.components.accordion-item', ['i' => $i])
                    @endfor
                @endif
            </div>
            @if ($isOwner)
                <p class="learn-btn text-center df aic jcc"><a class="btn mt32 fs18"
                        href="{{ route('settings_faq') }}">{{ __('EDIT_MY_FAQ') }}</a></p>
            @elseif (!$isProfile)
                <p class="learn-btn text-center df aic jcc"><a class="btn mt32 fs18"
                        href="{{ route('faq') }}">{{ __('FAQ_BUTTON_VIEW_ALL') }}</a></p>
            @endif
        </div>
    </section>
@endif

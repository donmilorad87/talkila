@extends('frontend.layouts.frontendlayout')
@section('content')
    <div class="oh posrelative">
        <div class="show-for-mobile possticky top0 zi999">
            @include('frontend.partials.components.mobile-page-navigation-header', [
                'page_title' => __('MY_FAQ'),
                'page_back_link' => route('settings_profile'),
            ])
        </div>
        @include('frontend.partials.components.settings-navigation-mobile')
        <div class="container">
            <div class="grid-x setting-page white-box">
                <div class="cell setting-tabs">
                    <div class="show-for-medium">
                        @include('frontend.partials.components.settings-menu', ['pointer' => __('MY_FAQ')])
                    </div>
                    <div class="tabs-content">
                        <h5>{{ __('MY_FAQ') }}</h5>
                        <p class="subTitle w-100">{{ __('MY_FAQ_DESCRIPTION') }}</p>

                        @if ($errors->any())
                            <ul class="alert alert-danger" role="alert">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif

                        @foreach ($faqs as $faq)
                            <form method="POST" action="{{ route('settings_faq.update', $faq->id) }}" class="mb16">
                                @csrf
                                @method('PUT')
                                <label for="faq-question-{{ $faq->id }}">{{ __('FAQ_QUESTION') }}</label>
                                <input type="text" id="faq-question-{{ $faq->id }}" name="question"
                                    value="{{ $faq->question }}" maxlength="255" required>
                                <label for="faq-answer-{{ $faq->id }}">{{ __('FAQ_ANSWER') }}</label>
                                <textarea id="faq-answer-{{ $faq->id }}" name="answer" rows="4" maxlength="2000" required>{{ $faq->answer }}</textarea>
                                <div class="df aic g1rem mt8">
                                    <button type="submit" class="btn warning">{{ __('SAVE') }}</button>
                                    <button type="submit" class="btn hollow"
                                        form="faq-delete-{{ $faq->id }}">{{ __('DELETE') }}</button>
                                </div>
                            </form>
                            <form method="POST" id="faq-delete-{{ $faq->id }}"
                                action="{{ route('settings_faq.delete', $faq->id) }}"
                                data-confirm="{{ __('FAQ_DELETE_CONFIRM') }}"
                                onsubmit="return confirm(this.dataset.confirm)">
                                @csrf
                                @method('DELETE')
                            </form>
                            <hr class="pr24">
                        @endforeach

                        @if ($faqs->count() < \App\Models\UserFaq::MAX_PER_USER)
                            <h5>{{ __('FAQ_ADD_QUESTION') }}</h5>
                            <form method="POST" action="{{ route('settings_faq.store') }}" class="mb16">
                                @csrf
                                <label for="faq-question-new">{{ __('FAQ_QUESTION') }}</label>
                                <input type="text" id="faq-question-new" name="question" value="{{ old('question') }}"
                                    maxlength="255" required>
                                <label for="faq-answer-new">{{ __('FAQ_ANSWER') }}</label>
                                <textarea id="faq-answer-new" name="answer" rows="4" maxlength="2000" required>{{ old('answer') }}</textarea>
                                <button type="submit" class="btn warning mt8">{{ __('ADD') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

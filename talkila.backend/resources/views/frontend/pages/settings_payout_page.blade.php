@extends('frontend.layouts.frontendlayout')
@section('content')
    <div class="container">
        <div class="show-for-mobile">
            @include('frontend.partials.components.mobile-page-navigation-header', [
                'page_title' => __('PAYOUT'),
                'page_back_link' => route('settings_profile'),
            ])
        </div>

        @include('frontend.partials.components.settings-navigation-mobile')

        @include('frontend.partials.pages.settings.settings-payouts-page')

    </div>
@endsection

<h2 class="profile-how__title mt60"> {{ __('HOW_TALKILA_WORKS') }} </h2>

<div class="df aic jcc">
    <div class="posrelative l10">
        <div class="profile-how__step--1">

            <div>
                @include('frontend.partials.svg.icons.talkila_logo_text')
            </div>
            <p class="firsterica">
                {{strtolower(__('TALKS'))}} <b>{{$userData['name']}}</b>
            </p>
            <p>
                @lang('AT_THE_AGREED_TIME')
            </p>

        </div>
        <div class="profile-how__step--2">

            <div>
                @include('frontend.partials.svg.icons.talkila_logo_text')
            </div>
            <p class="firsterica">
                {{strtolower(__('TALKS'))}} <b>@lang('YOU')</b>
            </p>
            <p>
                @lang('AT_THE_AGREED_TIME')
            </p>

        </div>

        <div class="profile-how__step--3">


            <p>
                ...@lang('EXTEND_YOUR_TALKS')
            </p>

        </div>

        <div class="profile-how__step--4">


            <p class="tac w-100 mb8 fs12">
                @lang('AND')
            </p>
            <div class="fl w-100">
                <p class="fl pl12">

                    <b>@lang('VIDEO_TALKS')</b>

                </p>
                <p class="fr pr12">
                    <b>@lang('VOICE_TALKS')</b>
                </p>
            </div>

        </div>

        <div class="profile-how__step--5">


            <p class="tac w-100 mb8 fs12">
                @lang('YOU')
            </p>

        </div>

        <div class="profile-how__step--6">

            <p class="tac w-100 mb8 fs12">
                {{$userData['name']}}
            </p>

        </div>
        <div class="seventhSmallerDivProfile">
            @include('frontend.partials.svg.icons.favicon')
        </div>
        @include('frontend.partials.svg.icons.how_talkila_works')
    </div>
</div>


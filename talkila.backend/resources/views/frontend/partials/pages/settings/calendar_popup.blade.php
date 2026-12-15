<div class="popupBase" id="calendar_popup" data-opened="0" role="dialog" aria-label="{{ __('CONNECT_YOUR_CALENDAR') }}">
    <div class="popuper ppR popupBackgroundGray">

        <div class="step-heading-wrap mt52 popupWhiteRounded">

            @include(
                'frontend.partials.pages.jtc.mobile-steps-navigation-3',
                [
                    'page_title' => __('CONNECT_YOUR_CALENDAR'),
                    'page_back_link' => '/jtc/welcome',
                    'save_button' => '0',

                    'back_popup' => 'calendar_popup',
                    'saveButtonText' => 'saveButtonText',
                ]
            )

            <p class="subTitle">{{ __('CHOOSE_CALENDAR_TEXT') }}</p>

            @include('frontend.partials.components.calendar_providers', [
                'from' => Route::current()->getName() === 'home' ? 'addCalendarFromHome' : 'addCalendarFromSettings',
            ])

        </div>

        <span class="closeSpanPopup dn">×</span>
    </div>
</div>

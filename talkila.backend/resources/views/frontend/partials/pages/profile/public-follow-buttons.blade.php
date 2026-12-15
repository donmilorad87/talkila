<div class="f1 small-10 fallowFavCont mr8 profile-follow--desktop">

    <div class="bwhite mr4p14 abmebutton w-100">

        @if ($userData['following'])
            <button class="btn warning profile-follow__unfollow w-100 mb0"
                data-user="{{ $userData['id'] }}">@include('frontend.partials.svg.icons.check-white')
                {{ __('FOLLOWING') }}
            </button>
        @else
            <button class="hollow btn w-100 secondary profile-follow__follow mb0"
                data-user="{{ $userData['id'] }}">
                {{ __('FOLLOW') }}
            </button>
        @endif

    </div>

</div>

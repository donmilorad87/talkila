<div class="w-100 mr12 pr8">

    @if ($follow === 1)
        <button class="btn w-100 hollow profile-follow__unfollow mb0" data-user="{{ $user_id }}">@include('frontend.partials.svg.icons.check-white')
                {{ __('FOLLOWING_PENDING') }}
        </button>
    @else
        <button class="btn w-100 hollow profile-follow__follow mb0" data-user="{{ $user_id }}">
                {{ __('FOLLOW') }}
        </button>
    @endif
</div>

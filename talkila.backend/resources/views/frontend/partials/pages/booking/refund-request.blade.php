{{-- Refunds only by admin review: the student asks with a reason, then sees the request's status here. --}}
<section class="refundRequest p16" aria-labelledby="refund-request-title">
    <h6 id="refund-request-title">{{ __('Refund') }}</h6>
    @if (session('refund_requested'))
        <p class="alert alert-success" role="status">{{ __('Your refund request was sent. An admin will review it.') }}</p>
    @endif
    @error('reason')
        <p class="alert alert-danger" role="alert">{{ $message }}</p>
    @enderror
    @if ($refundRequest)
        <p>
            <strong>{{ __('Status') }}:</strong>
            @switch($refundRequest->status)
                @case('approved') {{ __('Approved: the money was refunded.') }} @break
                @case('rejected') {{ __('Rejected') }} @break
                @default {{ __('Waiting for review') }}
            @endswitch
        </p>
        <p><strong>{{ __('Your reason') }}:</strong> {{ $refundRequest->reason }}</p>
        @if ($refundRequest->note)
            <p><strong>{{ __('Why it was rejected') }}:</strong> {{ $refundRequest->note }}</p>
        @endif
    @elseif ($canRequestRefund)
        <form method="POST" action="{{ route('booking_refund_request', $bookingId) }}">
            @csrf
            <label for="refund-reason">{{ __('Tell us why you want a refund. An admin reviews every request.') }}</label>
            <textarea id="refund-reason" name="reason" rows="3" maxlength="2000" required>{{ old('reason') }}</textarea>
            <button type="submit" class="btn hollow w-100 mt16">{{ __('Request a refund') }}</button>
        </form>
    @endif
</section>

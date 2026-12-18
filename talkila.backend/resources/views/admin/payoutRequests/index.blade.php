@extends('layout.mainlayout')
@section('content')
<h5 class="card-title">{{ __('Payout requests') }}</h5>

<div class="row">
    <div class="col-xl-12">
        <div class="card mb-30">
            <div class="card-body">
                <p>{{ __('Teachers request payouts of their available balance and they are sent automatically. Retry only a payout whose outcome stayed unknown; it is resent with the same key, so it is never paid twice.') }}</p>
                <div class="table-responsive">
                    <table class="table m-0 table-bordered">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">{{ __('Teacher') }}</th>
                            <th scope="col">{{ __('Amount') }}</th>
                            <th scope="col">{{ __('Destination') }}</th>
                            <th scope="col">{{ __('Status') }}</th>
                            <th scope="col">{{ __('Reference') }}</th>
                            <th scope="col">{{ __('Requested') }}</th>
                            <th scope="col">{{ __('Action') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($requests as $payout)
                            <tr>
                                <td>{{ $payout->id }}</td>
                                <td>{{ $payout->user?->username }}<br><small>{{ $payout->user?->email }}</small></td>
                                <td>{{ $payout->amount() }} €</td>
                                <td>{{ $payout->destination_masked }}</td>
                                <td>
                                    {{ __(ucfirst($payout->status)) }}
                                    @if ($payout->isStuck() && $payout->attempts >= $maxAttempts)<br><strong>{{ __('Needs attention: outcome unknown') }}</strong>@endif
                                    @if ($payout->failure_reason)<br><small>{{ $payout->failure_reason }}</small>@endif
                                    @if ($payout->processed_at)<br><small>{{ $payout->processed_at }}</small>@endif
                                    <br><small>{{ __('Attempts') }}: {{ $payout->attempts }}</small>
                                </td>
                                <td><small>{{ $payout->gateway_reference }}</small></td>
                                <td><small>{{ $payout->created_at }}</small></td>
                                <td>
                                    @if ($payout->status === 'processing')
                                        <form method="POST" action="{{ route('admin.payout-requests.retry', $payout->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-warning btn-sm">{{ __('Retry') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8">{{ __('No payout requests.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $requests->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

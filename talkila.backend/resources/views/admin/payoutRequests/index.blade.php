@extends('layout.mainlayout')
@section('content')
<h5 class="card-title">{{ __('Payout requests') }}</h5>
@if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if (session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger" role="alert">{{ implode(' ', $errors->all()) }}</div>@endif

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
                                        @if ($payout->gateway_reference !== null || $payout->attempts >= $maxAttempts)
                                            <details class="mt-2">
                                                <summary>{{ __('Resolve by hand') }}</summary>
                                                <form method="POST" action="{{ route('admin.payout-requests.resolve', $payout->id) }}">
                                                    @csrf
                                                    <p><small>{{ __('Check this payout in PayPal first. Nothing is sent: marking it failed returns the amount to the teacher, marking it paid closes it.') }}</small></p>
                                                    <label for="resolve-status-{{ $payout->id }}">{{ __('Status') }}</label>
                                                    <select id="resolve-status-{{ $payout->id }}" name="status" class="form-control form-control-sm" required>
                                                        <option value="paid">{{ __('Mark paid') }}</option>
                                                        @if ($payout->gateway_reference === null)
                                                            <option value="failed">{{ __('Mark failed') }}</option>
                                                        @endif
                                                    </select>
                                                    <label for="resolve-reason-{{ $payout->id }}">{{ __('Reason (what you checked in PayPal)') }}</label>
                                                    <textarea id="resolve-reason-{{ $payout->id }}" name="reason" class="form-control form-control-sm" required minlength="10" maxlength="400" rows="2"></textarea>
                                                    <button type="submit" class="btn btn-danger btn-sm mt-1">{{ __('Resolve') }}</button>
                                                </form>
                                            </details>
                                        @endif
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

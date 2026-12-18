@extends('layout.mainlayout')
@section('content')
<h5 class="card-title">{{ __('Refund requests') }}</h5>

<div class="row">
    <div class="col-xl-12">
        <div class="card mb-30">
            <div class="card-body">
                <p>{{ __('Refunds are never automatic: approve a request (to the wallet, or back the way it was paid) or reject it with a reason the student receives by e-mail.') }}</p>
                <div class="table-responsive">
                    <table class="table m-0 table-bordered">
                        <thead>
                        <tr>
                            <th scope="col">{{ __('Booking') }}</th>
                            <th scope="col">{{ __('Student') }}</th>
                            <th scope="col">{{ __('Talk') }}</th>
                            <th scope="col">{{ __('Amount') }}</th>
                            <th scope="col">{{ __('Paid with') }}</th>
                            <th scope="col">{{ __('Reason') }}</th>
                            <th scope="col">{{ __('Status') }}</th>
                            <th scope="col">{{ __('Decision') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($requests as $request)
                            @php($gateway = $gateways[$request->id])
                            <tr>
                                <td>
                                    <a href="{{ route('admin.bookings.show', $request->booking_id) }}">#{{ $request->booking_id }}</a><br>
                                    <small>{{ $request->booking?->start_call }}</small>
                                </td>
                                <td>{{ $request->user?->username }}<br><small>{{ $request->user?->email }}</small></td>
                                <td>{{ $request->booking?->talk?->headline }}</td>
                                <td>{{ $request->booking?->price }} €</td>
                                <td>{{ $gateway ? ucfirst($gateway['name']) : __('Wallet') }}</td>
                                <td>{{ $request->reason }}<br><small>{{ $request->created_at }}</small></td>
                                <td>
                                    {{ __(ucfirst($request->status)) }}
                                    @if ($request->method)<br><small>{{ $request->method === 'wallet' ? __('to the wallet') : __('to the original payment') }}</small>@endif
                                    @if ($request->note)<br><small>{{ $request->note }}</small>@endif
                                    @if ($request->decided_at)<br><small>{{ $request->decided_at }}</small>@endif
                                </td>
                                <td>
                                    @if ($request->isPending())
                                        @if ($paidOut[$request->id])
                                            <div class="alert alert-warning p-2" role="alert">{{ __('The teacher was already paid for this booking on :date. Approving refunds the student; the teacher share is taken back from the teacher balance.', ['date' => $paidOut[$request->id]]) }}</div>
                                        @endif
                                        <form method="POST" action="{{ route('admin.refund-requests.approve', $request->id) }}" class="mb-2">
                                            @csrf
                                            <label class="sr-only" for="method-{{ $request->id }}">{{ __('Refund to') }}</label>
                                            <select class="form-control mb-1" id="method-{{ $request->id }}" name="method">
                                                @if ($gateway)
                                                    <option value="gateway">{{ __('Original payment') }} ({{ ucfirst($gateway['name']) }})</option>
                                                @endif
                                                <option value="wallet">{{ __('Wallet') }}</option>
                                            </select>
                                            <button type="submit" class="btn btn-success btn-sm">{{ __('Approve') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.refund-requests.reject', $request->id) }}">
                                            @csrf
                                            <label class="sr-only" for="note-{{ $request->id }}">{{ __('Reason for rejecting') }}</label>
                                            <textarea class="form-control mb-1" id="note-{{ $request->id }}" name="note" rows="2" maxlength="2000" required
                                                      placeholder="{{ __('Reason for rejecting') }}"></textarea>
                                            <button type="submit" class="btn btn-danger btn-sm">{{ __('Reject') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8">{{ __('No refund requests.') }}</td></tr>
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

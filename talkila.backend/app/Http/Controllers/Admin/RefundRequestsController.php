<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\RefundFailed;
use App\Http\Controllers\Controller;
use App\Models\RefundRequest;
use App\Services\PayoutService;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** The admin review queue: every refund goes through here (approve to the wallet or the gateway, or reject). */
class RefundRequestsController extends Controller
{
    public function index(RefundService $refunds, PayoutService $payouts): View
    {
        abort_if(Gate::denies('booking_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $requests = RefundRequest::query()
            ->with(['user', 'booking.talk' => fn ($query) => $query->withTrashed()])
            ->orderByRaw('status = ? desc', [RefundRequest::STATUS['pending']])->latest('id')
            ->paginate(50);

        return view('admin.refundRequests.index', [
            'requests' => $requests,
            'gateways' => $requests->mapWithKeys(fn (RefundRequest $request) => [$request->id => $refunds->gateway($request->booking)]),
            'paidOut' => $requests->mapWithKeys(fn (RefundRequest $request) => [$request->id => $request->isPending() ? $payouts->paidOutAt($request->booking) : null]),
        ]);
    }

    public function approve(Request $request, RefundRequest $refundRequest, RefundService $refunds): RedirectResponse
    {
        abort_if(Gate::denies('booking_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $method = $request->validate(['method' => ['required', Rule::in(RefundRequest::METHODS)]])['method'];

        return $this->attempt($refundRequest, fn () => $refunds->approve($refundRequest, $request->user(), $method), __('Refund approved.'));
    }

    public function reject(Request $request, RefundRequest $refundRequest, RefundService $refunds): RedirectResponse
    {
        abort_if(Gate::denies('booking_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $note = $request->validate(['note' => 'required|string|max:2000'])['note'];

        return $this->attempt($refundRequest, fn () => $refunds->reject($refundRequest, $request->user(), $note), __('Refund request rejected.'));
    }

    private function attempt(RefundRequest $refundRequest, callable $decide, string $done): RedirectResponse
    {
        try {
            $decide();
        } catch (RefundFailed $exception) {
            Log::warning('Refund request not decided', ['refund_request' => $refundRequest->id, 'error' => $exception->getMessage()]);

            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $done);
    }
}

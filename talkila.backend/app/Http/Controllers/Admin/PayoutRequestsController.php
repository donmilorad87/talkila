<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\PayoutRefused;
use App\Http\Controllers\Controller;
use App\Models\PayoutRequest;
use App\Services\PayoutProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Teacher payout requests are sent automatically; admins see them and retry one whose outcome stayed unknown. */
class PayoutRequestsController extends Controller
{
    public function index(): View
    {
        abort_if(Gate::denies('payout_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.payoutRequests.index', [
            'requests' => PayoutRequest::query()->with('user')->latest('id')->paginate(50),
            'maxAttempts' => PayoutProcessor::MAX_ATTEMPTS,
        ]);
    }

    public function retry(Request $request, PayoutRequest $payoutRequest, PayoutProcessor $processor): RedirectResponse
    {
        abort_if(Gate::denies('payout_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        try {
            $processor->retry($payoutRequest, $request->user());
        } catch (PayoutRefused $refused) {
            return back()->with('error', $refused->getMessage());
        }

        return back()->with('success', __('Payout retried: :status.', ['status' => __(ucfirst($payoutRequest->fresh()->status))]));
    }
}

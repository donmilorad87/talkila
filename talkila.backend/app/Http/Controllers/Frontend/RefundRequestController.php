<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A student asks for a refund of their booking, with a reason; an admin decides (Admin\RefundRequestsController). */
class RefundRequestController extends Controller
{
    public function store(Request $request, RefundService $refunds, int $id): RedirectResponse
    {
        $booking = Booking::query()->findOrFail($id);
        abort_unless((int) $booking->participant_user_id === (int) $request->user()->id, 403);
        $reason = $request->validate(['reason' => 'required|string|max:2000'])['reason'];

        $refusal = $refunds->refusal($booking);
        if ($refusal !== null) {
            return back()->withErrors(['reason' => $refusal]);
        }
        $refunds->open($booking, $reason);

        return back()->with('refund_requested', true);
    }
}

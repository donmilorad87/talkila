<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Exceptions\PayoutRefused;
use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Models\PayoutRequest;
use App\Models\ProfilPayoutMethod;
use App\Services\PayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The teacher's payout page: balance, history, payout request and destination. Every route works on the logged-in
 * teacher only (no ids from the client) and every number is computed by PayoutService.
 */
class PayoutController extends Controller
{
    public function show(Request $request, PayoutService $payouts): View
    {
        $teacher = $request->user();
        $destination = $payouts->destination($teacher);

        return view('frontend.pages.settings_payout_page', [
            'page_name' => __('SETTINGS'),
            'loggedUserData' => UserController::loggedUserData($request)['data'],
            'balance' => $payouts->balance($teacher),
            'destination' => $destination,
            'holdUntil' => $destination ? $payouts->holdUntil($destination) : null,
            'requests' => PayoutRequest::query()->where('user_id', $teacher->id)->latest('id')->limit(100)->get(),
            'statements' => Payout::query()->where('user_id', $teacher->id)->where('price', '>', 0)->latest('payout_date')->limit(100)->get(),
        ]);
    }

    public function request(Request $request, PayoutService $payouts): RedirectResponse
    {
        // Only the amount is read; cents are derived here, never trusted from the browser.
        $amount = $request->validate(['amount' => ['required', 'regex:/^\d{1,7}([.,]\d{1,2})?$/']])['amount'];
        $cents = PayoutService::cents($amount) ?? 0; // the regex above already matched: 0 is refused by the service
        try {
            $payouts->request($request->user(), $cents);
        } catch (PayoutRefused $refused) {
            return back()->withErrors(['amount' => $refused->getMessage()]);
        }

        return back()->with('payout_status', __('Your payout was requested. It is sent automatically within a few minutes.'));
    }

    /** Payouts are PayPal-only (card #14): a bank account (IBAN) can no longer be saved as a destination. */
    public function destination(Request $request, PayoutService $payouts): RedirectResponse
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(['paypal'])],
            'paypal_email' => ['required', 'string', 'email:rfc', 'max:254'],
            'current_password' => ['required', 'current_password'],
        ]);
        $payouts->changeDestination($request->user(), ProfilPayoutMethod::METHOD['paypal'], mb_strtolower(trim($data['paypal_email'])));

        return back()->with('payout_status', __('Your payout destination was saved. For your security, payouts are possible :hours hours after a change.',
            ['hours' => PayoutService::HOLD_HOURS]));
    }
}

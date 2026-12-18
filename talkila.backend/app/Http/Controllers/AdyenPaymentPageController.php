<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\AdyenPaymentController;
use Illuminate\Contracts\Support\Renderable;

/**
 * Class AdyenPaymentPageController
 */
class AdyenPaymentPageController extends Controller
{
    /**
     * Show the application dashboard.
     *
     * @return Renderable
     */
    public function adyenPayment()
    {
        $adyenPayment = new AdyenPaymentController;
        $paymentMethods = json_encode($adyenPayment->adyenPaymentMethods());

        return view('adyen_payment', compact('paymentMethods'));
    }
}

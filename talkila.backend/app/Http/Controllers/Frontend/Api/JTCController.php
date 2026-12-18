<?php

namespace App\Http\Controllers\Frontend\Api;

use App\Http\Controllers\Api\V1\Admin\JoinTheClubApiController;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApiRequests\StoreBillingAddressRequest;

class JTCController extends Controller
{
    //
    public function joinTheClubAccount(StoreBillingAddressRequest $request)
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        $joinTheClubAccountingObject = new JoinTheClubApiController;
        $joinTheClubAccounting = $joinTheClubAccountingObject->joinTheClubAccounting($request)->getData(true);

        return $joinTheClubAccounting;
    }
}

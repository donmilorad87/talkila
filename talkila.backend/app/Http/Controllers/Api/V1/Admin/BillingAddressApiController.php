<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\Handler;
use App\Http\Controllers\Controller;
use App\ModelsApi\BillingAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * @OA\Tag(
 *     name="BillingAddress",
 *     description="Everything about Billing Address",
 * )
 */

/**
 * @OA\Get(
 *      path="/v1/user-accounting",
 *      operationId="userAccounting",
 *      tags={"BillingAddress"},
 *      summary="Method userAccounting of BillingAddressApiController",
 *      description="Method userAccounting of BillingAddressApiController",
 *
 *      @OA\Response(
 *          response=200,
 *          description="successful operation",
 *       ),
 *      @OA\Response(response=400, description="Bad request"),
 *      @OA\Response(response=404, description="Resource Not Found"),
 *      @OA\Response(response=500, description="Server error"),
 *      @OA\Response(response=503, description="Service unavailable"),
 *      security={
 *         {
 *             "bearer_token": {}
 *         }
 *     },
 * )
 */
class BillingAddressApiController extends Controller
{
    /**
     * @return JsonResponse
     */
    public function userAccounting(Request $request)
    {
        try {
            Log::notice("\n\n".'::BillingAddressApiController::userAccounting::$request');
            Log::notice($request->except(Controller::SECRET_INPUT));

            $requestedUserBilling = $request->user();

            // $userBillingAddress = BillingAddress::query()
            //     ->select(['id', 'street', 'zipcode', 'city', 'tax_number', 'countries_id', 'vat', 'pays_vat'])
            //     ->selectRaw("IF(company_name IS NULL AND iban_recipient_name IS NOT NULL, iban_recipient_name, company_name) AS company_name")
            //     ->where('state', BillingAddress::STATE['valid'])
            //     ->where(function ($query) use ($requestedUserBilling) {
            //         $query->where(function ($query2) use ($requestedUserBilling) {
            //             $query2->where('id', $requestedUserBilling->billing_address_id);
            //         });
            //     })
            //     ->first();

            $userBillingAddress = BillingAddress::query()
                ->select(['id', 'countries_id', 'street', 'street', 'zipcode', 'city', 'company_name', 'tax_number', 'iban_recipient_name', 'email', 'vat', 'pays_vat'])
                ->selectRaw('CASE WHEN company_name IS NULL AND iban_recipient_name IS NOT NULL THEN iban_recipient_name ELSE company_name END AS company_name')
                ->where('state', BillingAddress::STATE['valid'])
                ->where('id', '!=', 1)
                ->where('user_id', $request->user()->id)
                ->first();

            // This will be removed at the later stage.
            if (! $userBillingAddress) {
                $userBillingAddress = $requestedUserBilling->billingAddress()->select(['id', 'street', 'zipcode', 'city', 'tax_number', 'countries_id', 'vat', 'pays_vat'])
                    ->selectRaw('CASE WHEN company_name IS NULL AND iban_recipient_name IS NOT NULL THEN iban_recipient_name ELSE company_name END AS company_name')
                    ->where(function ($query) use ($requestedUserBilling) {
                        $query->where(function ($query2) use ($requestedUserBilling) {
                            $query2->where('id', $requestedUserBilling->billing_address_id);
                        });
                    })
                    ->latest()
                    ->first();
            }

            if (! empty($userBillingAddress)) {
                $response = response()->json([
                    'data' => $userBillingAddress,
                    'message' => 'Logged in user accounting data',
                    'success' => true,
                ]);

                Log::notice("\n\n".'::BillingAddressApiController::userAccounting::$response');
                Log::notice($response);

                return $response;
            }

            $response = response()->json([
                'message' => 'Logged in user dont have accounting data',
                'success' => true,
            ], 200);

            Log::notice("\n\n".'::BillingAddressApiController::userAccounting::$response');
            Log::notice($response);

            return $response;
        } catch (\Exception $exception) {
            Log::notice(self::class.'::'.__FUNCTION__.' (ERROR)::');

            app(Handler::class)->report($exception, Handler::PRIORITY['HIGH'], Handler::TYPE_EXCEPTION_2201, self::class, __FUNCTION__);

            return response()->json([
                'message' => 'Error: '.Handler::TYPE_EXCEPTION_2201,
                'success' => false,
            ], 500);
        }
    }
}

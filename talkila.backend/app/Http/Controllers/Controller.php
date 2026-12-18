<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *      version="1.0.0",
 *      title="L5 OpenApi",
 *      description="L5 Swagger OpenApi description",
 *
 *      @OA\Contact(
 *          email="darius@matulionis.lt"
 *      ),
 *
 *     @OA\License(
 *         name="Apache 2.0",
 *         url="http://www.apache.org/licenses/LICENSE-2.0.html"
 *     )
 * )
 */

/**
 *  @OA\Server(
 *      url="",
 *      description="L5 Swagger OpenApi dynamic host server"
 *  )
 */
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /** Request fields never written to the log: Log::notice($request->except(Controller::SECRET_INPUT)). */
    public const SECRET_INPUT = ['password', 'password_confirmation', 'new_password', 'new_password_confirmation',
        'new_password_confirmed', 'old_password', 'current_password', 'app_password', 'token', 'accessToken', 'access_token'];
}

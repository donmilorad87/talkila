<?php

namespace App\Http\Controllers;

use App\Exceptions\Handler;
use App\Http\Requests\SocketParticipantRequest;
use App\Models\SocketParticipant;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SocketParticipantController extends Controller
{
    public function store(SocketParticipantRequest $request)
    {
        Log::notice("\n\n".self::class.'::'.__FUNCTION__.'::$request');
        Log::notice($request->except(Controller::SECRET_INPUT));
        DB::beginTransaction();

        try {
            $socketParticipant = SocketParticipant::create($request->all());
            DB::commit();
        } catch (Exception $exception) {
            DB::rollBack();

            Log::notice(self::class.'::'.__FUNCTION__.' (ERROR)::');
            app(Handler::class)->report($exception, Handler::PRIORITY['URGENT'], Handler::TYPE_EXCEPTION_9200, self::class, __FUNCTION__);
        }
    }
}

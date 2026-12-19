<?php

namespace App\Http\Controllers;

use App\Exceptions\Handler;
use App\Models\SocketCallsProtocol;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SocketCallsProtocolController extends Controller
{
    public static function store(Request $request)
    {
        Log::notice("\n\n".self::class.'::'.__FUNCTION__.'::$request');
        Log::notice($request->except(Controller::SECRET_INPUT));
        DB::beginTransaction();

        try {
            $request->headers->set('Time-Zone-Offset-UTC', $_COOKIE['timezone'] ?? '');
            // Only the fields handleEvents() chose on the server; created_at is the database's clock.
            SocketCallsProtocol::create([
                'socket_room_id' => (int) $request->input('socket_room_id'),
                'socket_participant_id' => (int) $request->input('socket_participant_id'),
                'event' => (int) $request->input('event'),
                'support_data' => (string) $request->input('support_data', ''),
            ]);
            DB::commit();
        } catch (Exception $exception) {
            DB::rollBack();

            Log::notice(self::class.'::'.__FUNCTION__.' (ERROR)::');
            app(Handler::class)->report($exception, Handler::PRIORITY['URGENT'], Handler::TYPE_EXCEPTION_9000, self::class, __FUNCTION__);
        }
    }
}

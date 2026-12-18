<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\Handler;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PayoutAndBookingsManagementController
{
    /** @return bool false when it failed (the error is reported and nothing changed) */
    public function processCompletedBookings(): bool
    {
        try {
            DB::beginTransaction();

            $dTodayDate = date('Y-m-d 00:00:00');
            $dCaptureDate = date('Y-m-d H:i:00', strtotime('-2 days'));

            $oBookings = Booking::query()
                ->select('id', 'price', 'start_call', 'state', 'booking_type')
                ->whereIn('state', [Booking::STATE['paid'], Booking::STATE['captured']])
                ->where('start_call', '<', $dTodayDate)
                ->withoutOpenRefundRequest()
                ->with('talksFeedback:id,booking_id,stars_content');

            // By id: chunk() pages by offset and skipped bookings once earlier ones left the paid state.
            $oBookings->chunkById(50, function ($batch) use ($dCaptureDate) {
                /**
                 * @var $oBookingItem \App\Models\Booking
                 */
                foreach ($batch as $oBookingItem) {
                    if (isset($oBookingItem->talksFeedback->stars_content) &&
                        $oBookingItem->talksFeedback->stars_content < 2 &&
                        $oBookingItem->booking_type != Booking::BOOKING_TYPE['extended_call'] &&
                        $oBookingItem->booking_type != Booking::BOOKING_TYPE['extension'] &&
                        ($oBookingItem->state == Booking::STATE['paid'] || $oBookingItem->state == Booking::STATE['captured'])
                    ) {
                        BookingsController::createBookingProtocolEvent($oBookingItem->id, Booking::STATE['review']);

                        $oBookingItem->state = Booking::STATE['review'];
                        $oBookingItem->save();
                    } else {
                        if ($oBookingItem->start_call < $dCaptureDate && $oBookingItem->state == Booking::STATE['paid']) {
                            BookingsController::createBookingProtocolEvent($oBookingItem->id, Booking::STATE['completed']);

                            $oBookingItem->state = Booking::STATE['completed'];
                            $oBookingItem->save();
                        }
                    }
                }
            });

            DB::commit();

            return true;
        } catch (\Throwable $exception) {
            DB::rollBack();
            Log::notice(self::class.'::'.__FUNCTION__.' (ERROR)::');

            app(Handler::class)->report($exception, Handler::PRIORITY['URGENT'], Handler::TYPE_EXCEPTION_1001, self::class, __FUNCTION__);

            return false;
        }
    }
}

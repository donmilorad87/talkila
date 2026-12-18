<?php

namespace App\Console\Commands;

use App\Entity\StateTypes;
use App\Models\Booking;
use App\Models\RefundRequest;
use App\Models\SocketRoom;
use App\Services\RefundService;
use Illuminate\Console\Command;

/**
 * Teacher no-shows: opens a refund request for each paid booking whose call ended without the teacher, for an admin to
 * review. It never refunds by itself (refunds only by admin review, 2026-12-18).
 */
class RefundIfSupplierDidNotShow extends Command
{
    protected $signature = 'bookings:refund';

    protected $description = 'Opens a refund request (for admin review) for every booking the teacher did not show up to.';

    public function handle(RefundService $refunds): int
    {
        $opened = 0;
        SocketRoom::query()
            ->where('teacher_joined', StateTypes::NO)
            ->where('talk_end_time', '<', now())
            ->whereHas('booking', fn ($query) => $query->where('state', Booking::STATE['paid']))
            ->whereNotIn('booking_id', RefundRequest::query()->select('booking_id'))
            ->with('booking')
            ->chunkById(200, function ($rooms) use ($refunds, &$opened) {
                foreach ($rooms as $room) {
                    $refunds->open($room->booking, 'The teacher did not show up to the talk.');
                    $opened++;
                }
            });
        $this->info("Opened {$opened} refund request(s) for admin review.");

        return self::SUCCESS;
    }
}

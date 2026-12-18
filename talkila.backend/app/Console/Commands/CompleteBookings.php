<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\PayoutAndBookingsManagementController;
use App\Services\PayoutService;
use Illuminate\Console\Command;

class CompleteBookings extends Command
{
    protected $signature = 'complete:bookings';

    protected $description = 'Completes finished talks and credits the teacher share to the teacher balance';

    public function handle(PayoutService $payouts): int
    {
        if (! (new PayoutAndBookingsManagementController)->processCompletedBookings()) {
            return self::FAILURE;
        }
        $this->info($payouts->creditEarnings().' bookings credited');

        return self::SUCCESS;
    }
}

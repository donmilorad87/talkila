<?php

namespace App\Console\Commands;

use App\Services\PayoutProcessor;
use Illuminate\Console\Command;

class PayoutProcess extends Command
{
    protected $signature = 'payout:process';

    protected $description = 'Sends the teachers\' payout requests and follows them until paid or failed';

    public function handle(PayoutProcessor $processor): int
    {
        $processor->run();

        return self::SUCCESS;
    }
}

<?php

namespace App\Console;

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\StaticMetric::class,
        Commands\CheckInactiveUsers::class,
        Commands\CheckNotVerifiedAccounts::class,
        Commands\CheckTalkStartTimeOneMinute::class,
        Commands\CheckTalkStartTimeTenMinutes::class,
        Commands\SynchronizeCalendarEvents::class,
        // Twilio commands (merged from twiliobackend)
        Commands\NotifyCallDuration::class,
        Commands\StartNewRooms::class,
    ];

    /**
     * Define the application's command schedule.
     *
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // In-process on purpose: Hostinger disables proc_open/exec, and $schedule->command() would start each task as
        // a child process (every task failed there). Every-minute tasks never overlap; a lock left by a crashed run
        // expires after 5 minutes.
        $this->artisan($schedule, 'static:metric')->dailyAt('00:05');
        $this->artisan($schedule, 'update:users_inactive')->dailyAt('00:15');
        $this->artisan($schedule, 'remove:not_verified_users')->everyThirtyMinutes();
        $this->artisan($schedule, 'calendars:sync')->dailyAt('00:00');
        // Teacher no-shows only open refund requests for admin review; it never moves money.
        $this->artisan($schedule, 'bookings:refund')->everyTenMinutes()->withoutOverlapping(10);
        // Finished talks credit the teacher's balance; payout requests are sent and followed without admin approval.
        $this->artisan($schedule, 'complete:bookings')->everyFifteenMinutes()->withoutOverlapping(15);
        $this->artisan($schedule, 'payout:process')->everyFiveMinutes()->withoutOverlapping(15);

        foreach (['check_talk_start_time_one_minute', 'check_talk_start_time_ten_minutes', 'calendars:fetch',
            'notify:duration', 'start:newroom'] as $command) {
            $this->artisan($schedule, $command)->everyMinute()->withoutOverlapping(5);
        }
    }

    /** Runs an artisan command inside the schedule:run process; the name is the command (needed for overlap locks). */
    private function artisan(Schedule $schedule, string $command): CallbackEvent
    {
        return $schedule->call(function () use ($command) {
            $exitCode = Artisan::call($command);
            if ($exitCode !== 0) {
                Log::error("Scheduled command {$command} failed with exit code {$exitCode}", ['output' => Artisan::output()]);
            }
        })->name($command);
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

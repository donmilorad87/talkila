<?php

namespace Tests\Feature\Architecture;

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Hostinger disables proc_open and exec. $schedule->command() starts each task as a child process (Symfony Process),
 * so on production every scheduled task failed ("The Process class relies on proc_open") while schedule:run said DONE.
 * Scheduled tasks therefore run in-process: $schedule->call(fn () => Artisan::call(...))->name(...).
 */
class ScheduleRunsInProcessTest extends TestCase
{
    /** Scheduled by the blazingsun/laravel-gdpr package itself; that package is fixed upstream. */
    private const PACKAGE_EVENTS = ['gdpr:retention'];

    /** @return list<Event> */
    private function appEvents(): array
    {
        return array_values(array_filter(
            app(Schedule::class)->events(),
            fn ($event) => ! in_array(trim((string) $event->description), self::PACKAGE_EVENTS, true)
                && ! str_contains((string) $event->command, 'gdpr:retention'),
        ));
    }

    public function test_every_scheduled_task_runs_in_process_without_a_child_process(): void
    {
        $events = $this->appEvents();

        $this->assertNotEmpty($events);
        foreach ($events as $event) {
            $this->assertInstanceOf(CallbackEvent::class, $event, "\"{$event->command}\" would need proc_open on production");
        }
    }

    public function test_every_scheduled_task_names_an_existing_artisan_command(): void
    {
        $commands = array_keys(Artisan::all());

        foreach ($this->appEvents() as $event) {
            $this->assertContains($event->description, $commands, 'a misspelt command name fails on every run');
        }
    }

    public function test_tasks_keep_their_timing(): void
    {
        $timing = [];
        foreach ($this->appEvents() as $event) {
            $timing[$event->description] = $event->expression;
        }

        $this->assertEquals([ // order does not matter
            'static:metric' => '5 0 * * *',
            'update:users_inactive' => '15 0 * * *',
            'remove:not_verified_users' => '*/30 * * * *',
            'check_talk_start_time_one_minute' => '* * * * *',
            'check_talk_start_time_ten_minutes' => '* * * * *',
            'calendars:fetch' => '* * * * *',
            'calendars:sync' => '0 0 * * *',
            'notify:duration' => '* * * * *',
            'start:newroom' => '* * * * *',
            'bookings:refund' => '*/10 * * * *',
            'complete:bookings' => '*/15 * * * *',
            'payout:process' => '*/5 * * * *',
        ], $timing);
    }

    public function test_money_tasks_never_run_twice_at_once(): void
    {
        foreach (['bookings:refund', 'complete:bookings', 'payout:process'] as $command) {
            $event = collect($this->appEvents())->sole(fn ($event) => $event->description === $command);

            $this->assertTrue($event->withoutOverlapping, $command);
        }
    }
}

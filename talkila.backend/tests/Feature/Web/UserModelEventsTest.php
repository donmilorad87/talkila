<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/** The User "created" listener (verification token, default role, billing address) is registered once, not per instance. */
class UserModelEventsTest extends TestCase
{
    public function test_creating_user_instances_does_not_add_listeners(): void
    {
        new User;
        $before = count(Event::getListeners('eloquent.created: '.User::class));

        foreach (range(1, 5) as $ignored) {
            new User;
        }

        $this->assertSame($before, count(Event::getListeners('eloquent.created: '.User::class)));
    }
}

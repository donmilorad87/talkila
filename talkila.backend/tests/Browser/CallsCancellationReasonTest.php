<?php

namespace Tests\Browser;

use App\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CallsCancellationReasonTest extends DuskTestCase
{
    public function test_index()
    {
        $admin = User::find(1);
        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin);
            $browser->visit(route('admin.callscancellationreason.index'));
            $browser->assertRouteIs('admin.callscancellationreason.index');
        });
    }
}

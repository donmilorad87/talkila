<?php

namespace Tests\Browser;

use App\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class StaticBlockedUserTest extends DuskTestCase
{
    public function test_index()
    {
        $admin = User::find(1);
        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin);
            $browser->visit(route('admin.staticblockeduser.index'));
            $browser->assertRouteIs('admin.staticblockeduser.index');
        });
    }
}

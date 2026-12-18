<?php

namespace Tests\Browser;

use App\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class StaticReviewsTest extends DuskTestCase
{
    public function test_index()
    {
        $admin = User::find(1);
        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin);
            $browser->visit(route('admin.staticreviews.index'));
            $browser->assertRouteIs('admin.staticreviews.index');
        });
    }
}

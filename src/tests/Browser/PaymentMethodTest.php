<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use App\Models\User;
use App\Models\Item;

class PaymentMethodTest extends DuskTestCase
{
    /**
     * A Dusk test example.
     *
     * @return void
     */
    public function testExample()
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                    ->assertSee('Laravel');
        });
    }

    public function test_支払い方法を選択すると表示が即時反映される()
    {
        $this->browse(function (Browser $browser) {
            $user = User::factory()->create();
            $item = Item::factory()->create();

            $browser->loginAs($user)
                ->visit("/purchase/{$item->id}") // ← ここが /purchase/{item}
                ->assertPresent('select[name="payment_method"]')
                ->select('payment_method', 'credit_card') // ← カラムが 'credit_card'
                ->pause(300) // JavaScriptで即時反映されるなら少し待つ
                ->assertSee('カード払い'); // ← 表示が「カード払い」ならOK
        });
    }
}

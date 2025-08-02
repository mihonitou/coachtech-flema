<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\ShipmentAddress;

class PaymentMethodFeatureTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_example()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
    public function test_ログインユーザーが支払い情報を送信できる()
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $this->actingAs($user);

        $item = \App\Models\Item::factory()->create([
            'sold' => false,
        ]);


        // 住所の事前登録
        ShipmentAddress::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'postal_code' => '222-3333',
            'address' => '静岡市葵区黒金町2-2',
        ]);


        $response = $this->post("/purchase/{$item->id}", [
            'payment_method' => 'credit_card',
            'postal_code' => '222-3333',
            'address' => '静岡市葵区黒金町2-2',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasNoErrors();

        $response->assertRedirect(route('purchase.show', ['item' => $item->id])); // ←※ここは実際のルート名に合わせて


        $this->assertAuthenticated();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Item;
use App\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseTest extends TestCase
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

    public function test_ログインユーザーは商品を購入できる()
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $seller = User::factory()->create();

        $item = Item::factory()->create([
            'user_id' => $seller->id,
            'sold' => false,
        ]);

        // 購入に必要なデータ
        $formData = [
            'postal_code' => '111-2222',
            'address' => '静岡市葵区追手町1-1-1',
            'building' => 'テストビル301',
            'payment_method' => 'convenience',
        ];

        $response = $this->actingAs($user);
        // ✅ ログイン状態の確認（追加！）
        $this->assertAuthenticatedAs($user);
        // ポストリクエスト
        $response = $this->post("/purchase/{$item->id}", $formData);

        $response->assertRedirect(route('purchase.show', ['item' => $item->id]));

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'sold' => true,
        ]);

        $this->assertDatabaseHas('purchases', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'payment_method' => 'convenience',
        ]);

        $this->assertDatabaseHas('shipment_addresses', [
            'item_id' => $item->id,
            'user_id' => $user->id,
            'postal_code' => '111-2222',
            'address' => '静岡市葵区追手町1-1-1',
            'building' => 'テストビル301',

        ]);
    }

    public function test_購入済みの商品は商品一覧にSoldと表示される()
    {
        $item = \App\Models\Item::factory()->create([
            'name' => '購入済み商品',
            'sold' => true,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('<div class="sold-label">Sold</div>', false); // ←ここがポイント！
    }

    public function test_購入履歴がマイページに表示される()
    {
        // 1. 購入者を作成
        /** @var \App\Models\User $buyer */
        $buyer = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // 2. 出品者を作成（出品者がいないと $item->user 参照でエラーになる場合がある）
        /** @var \App\Models\User $seller */
        $seller = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // 3. 商品を作成（出品者の所有物として）
        $item = Item::factory()->create([
            'user_id' => $seller->id,
            'name' => '購入した商品ABC',
            'sold' => true,
        ]);

        // 4. 購入レコード作成
        Purchase::factory()->create([
            'user_id' => $buyer->id,
            'item_id' => $item->id,
        ]);

        // 5. buyer でログインしてマイページアクセス（購入タブに切り替え）
        $response = $this->actingAs($buyer)->get('/mypage?page=buy');

        // 6. 表示確認（購入商品が表示される）
        $response->assertStatus(200);
        $response->assertSee('購入した商品ABC');
    }
}

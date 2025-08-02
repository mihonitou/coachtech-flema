<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Item;
use App\Models\Purchase;

class ShipmentAddressUpdateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     *
     * @return void
     */

    public function test_ログインユーザーは送付先住所を登録できる()
    {
        // ユーザー作成＋ログイン
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $this->actingAs($user);

        // テスト用住所データ
        $data = [
            'postal_code' => '333-4444',
            'address' => '静岡市葵区相生町3-3',
        ];

        $item = Item::factory()->create(); // テスト内で事前に作成しておく
        // POSTリクエスト送信（ルート名は例です）

        $response = $this->put(route('purchase.address.update', ['item' => $item->id]), $data);

        $response->dump(); // ★追加
        // リダイレクト先
        $response->assertRedirect(route('purchase.address.edit', ['item' => $item->id]));

        // DBに正しく登録されたか
        $this->assertDatabaseHas('shipment_addresses', [
            'user_id' => $user->id,
            'postal_code' => '333-4444',
            'address' => '静岡市葵区相生町3-3',
        ]);
    }

    public function test_購入した商品に送付先住所が紐づいて登録される(): void
    {
        // テストユーザーを作成してログイン
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $this->actingAs($user);

        // 商品を作成（出品者は別ユーザー）
        $seller = User::factory()->create();
        $item = Item::factory()->create(['user_id' => $seller->id]);

        // 購入情報を作成（まだ住所は登録されていない状態）
        $purchase = Purchase::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);

        // 登録する住所データ
        $data = [
            'postal_code' => '333-4444',
            'address' => '静岡市葵区相生町3-3',
            'building' => null, // 建物名なしでもOK
        ];

        // PUTリクエストで住所更新
        $response = $this->put(route('purchase.address.update', ['item' => $item->id]), $data);

        // リダイレクト先を確認
        $response->assertRedirect(route('purchase.address.edit', ['item' => $item->id]));

        // 購入情報に紐づく住所が正しく登録されたか確認
        $this->assertDatabaseHas('shipment_addresses', [
            'user_id' => $user->id,
            'postal_code' => '333-4444',
            'address' => '静岡市葵区相生町3-3',
            'purchase_id' => $purchase->id, // 紐づいているかチェック
        ]);
    }
}

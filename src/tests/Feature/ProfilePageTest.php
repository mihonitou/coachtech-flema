<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Item;
use App\Models\Purchase;

class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_プロフィールページでユーザー情報が正しく表示される()
    {
        // Arrange: ユーザーと商品データの準備
        /** @var \App\Models\User $user */
        $user = User::factory()->create([
            'name' => 'テストユーザー',
        ]);

        // ユーザーが出品した商品
        $itemsSold = Item::factory()->count(1)->create([
            'user_id' => $user->id,
            'name' => '出品商品A',
        ]);

        // 他のユーザーが出品し、テストユーザーが購入した商品
        $seller = User::factory()->create();
        $purchasedItems = Item::factory()->count(1)->create([
            'user_id' => $seller->id,
            'name' => '購入商品B',
            'sold' => true,
        ]);

        foreach ($purchasedItems as $item) {
            Purchase::factory()->create([
                'user_id' => $user->id,
                'item_id' => $item->id,
            ]);
        }

        // Act: ログインしてプロフィールページを表示
        $response = $this->actingAs($user)->get('/mypage?page=purchase');

        // Assert: 正しく表示されているか検証
        $response->assertStatus(200);
        $response->assertSee('テストユーザー');

        dd($purchasedItems->pluck('name'));

        foreach ($itemsSold as $item) {
            $response->assertSee($item->name);
        }

        foreach ($purchasedItems as $item) {
            $response->assertSee($item->name);
        }
    }
}

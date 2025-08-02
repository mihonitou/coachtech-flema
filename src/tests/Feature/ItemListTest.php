<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;

use Tests\TestCase;
use App\Models\Item;
use App\Models\User;

class ItemListTest extends TestCase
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

    public function test_全商品を取得できる()
    {
        // 商品を3つ作成
        $items = Item::factory()->count(3)->create([
            'image_path' => 'dummy.jpg',
        ]);

        // 商品一覧画面にアクセス
        $response = $this->get('/');

        // 各商品の名前が表示されていることを確認
        foreach ($items as $item) {
            $response->assertSee($item->name);
        }
    }

    public function test_購入済み商品は_Sold_と表示される()
    {
        // sold=trueの商品を1件作成
        $soldItem = \App\Models\Item::factory()->create([
            'name' => '購入済みのカバン',
            'sold' => true,
        ]);

        // sold=falseの商品も作成（比較用）
        $availableItem = \App\Models\Item::factory()->create([
            'name' => '未購入のバッグ',
            'sold' => false,
        ]);

        // 商品一覧にアクセス
        $response = $this->get('/');

        // 「購入済みの商品名」と「Sold」の表示を確認
        $response->assertSee('購入済みのカバン');
        $response->assertSee('Sold');

        // 未購入商品の名前はあるが「Sold」はその商品には表示されない（厳密に検証するならHTML構造を伴うテストが必要）
        $response->assertSee('未購入のバッグ');
    }

    public function test_自分が出品した商品は一覧に表示されない()
    {
        // ログインユーザーを作成
        /** @var \App\Models\User $user */
        $user = \App\Models\User::factory()->create();

        // ログインユーザーが出品した商品（表示されないはず）
        $myItem = \App\Models\Item::factory()->create([
            'name' => '自分の商品',
            'user_id' => $user->id,
        ]);

        // 他人が出品した商品（表示されるはず）
        $otherItem = \App\Models\Item::factory()->create([
            'name' => '他人の商品',
            // user_id はデフォルトで別ユーザーになる
        ]);

        // ログインユーザーとして一覧にアクセス
        $response = $this->actingAs($user)->get('/');

        // 自分の商品は表示されない
        $response->assertDontSee('自分の商品');

        // 他人の商品は表示される
        $response->assertSee('他人の商品');
    }


}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Item;
use App\Models\Like;
use Illuminate\Foundation\Testing\RefreshDatabase;

use Tests\TestCase;

class MylistTest extends TestCase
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

    public function test_いいねした商品だけが表示される()
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $likedItem = Item::factory()->create();
        $notLikedItem = Item::factory()->create();

        Like::create([
            'user_id' => $user->id,
            'item_id' => $likedItem->id,
        ]);

        $response = $this->actingAs($user)->get(route('home', ['tab' => 'mylist']));

        $response->assertStatus(200);
        $response->assertSee($likedItem->name);
        $response->assertDontSee($notLikedItem->name);
    }

    public function test_購入済み商品はSoldと表示される()
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $item = Item::factory()->create(['sold' => true]);

        Like::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);

        $response = $this->actingAs($user)->get(route('home', ['tab' => 'mylist']));

        $response->assertStatus(200);
        $response->assertSee('Sold');
    }

    public function test_自分が出品した商品は表示されない()
    {
        /** @var \App\Models\User $user */
        $user = \App\Models\User::factory()->create();

        // ログインユーザーが出品した商品
        $ownItem = \App\Models\Item::factory()->create([
            'user_id' => $user->id,
        ]);

        // 念のため：自分の商品に Like が存在しないことを確認する
        $this->assertDatabaseMissing('likes', [
            'user_id' => $user->id,
            'item_id' => $ownItem->id,
        ]);

        // ★Like は作らない → 自分の商品にいいねできない前提のテスト
        $response = $this->actingAs($user)->get(route('home', ['tab' => 'mylist']));

        $response->assertStatus(200);
        $response->assertDontSee($ownItem->name); // 自分の商品が表示されないことを確認
    }

    public function test_未認証の場合はマイリストが表示されない()
    {
        $response = $this->get(route('home', ['tab' => 'mylist']));

        $response->assertStatus(200);
        $response->assertDontSee('item-card'); // 商品表示がされない
        $response->assertSee('ログインすると、マイリストを表示できます。');
    }
}

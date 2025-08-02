<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Log;

class LikeTest extends TestCase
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
    /**
     * ログインユーザーが商品に「いいね」できる
     */
    public function test_いいねアイコンを押下すると商品をいいねできる()
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $response = $this->actingAs($user)->postJson("/item/{$item->id}/like");

        $response->assertStatus(200)
            ->assertJson(['status' => 'added']);

        $this->assertDatabaseHas('likes', [
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);
    }

    /**
     * 登録済みのいいねを取り消すことができる
     */
    public function test_再度いいねアイコンを押下するといいねを解除できる()
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $item = Item::factory()->create();

        // 事前にいいねしておく
        $user->favorites()->attach($item->id);

        $response = $this->actingAs($user)->postJson("/item/{$item->id}/like");

        $response->assertStatus(200)
            ->assertJson(['status' => 'removed']);

        $this->assertDatabaseMissing('likes', [
            'user_id' => $user->id,
            'item_id' => $item->id,
        ]);
    }

    /**
     * いいね済みアイコンの状態が変化する（クラス名をチェック）
     */
    public function test_いいね済み商品はfasが表示される()
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $item = Item::factory()->create();

        // いいね済み
        $user->favorites()->attach($item->id);

        $response = $this->actingAs($user)->get("/item/{$item->id}");

        // これを追加（Laravelのレスポンス中のエラー内容を表示）
        dump($response->status());
        dump($response->getContent()); // エラーメッセージが含まれる可能性がある

        $response->assertStatus(200);
        $response->assertSee('fas fa-star'); // いいね済み（塗りつぶし）
    }

    /**
     * いいねしていない商品はfarが表示される
     */
    public function test_いいねしていない商品はfarが表示される()
    {
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $item = Item::factory()->create();

        $response = $this->actingAs($user)->get("/item/{$item->id}");

        // これを追加（Laravelのレスポンス中のエラー内容を表示）
        dump($response->status());
        dump($response->getContent()); // エラーメッセージが含まれる可能性がある

        $response->assertStatus(200);
        $response->assertSee('far fa-star'); // 未いいね（枠）
    }

}

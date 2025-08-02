<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;


class ItemSearchTest extends TestCase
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

    public function test_商品名で部分一致検索ができる()
    {
        // 商品データ作成
        Item::factory()->create(['name' => 'コーヒーミル']);
        Item::factory()->create(['name' => 'エスプレッソマシン']);
        Item::factory()->create(['name' => 'ミルクフォーマー']);

        // 「ミル」で検索
        $response = $this->get('/?keyword=ミル');

        // 「ミル」が含まれる商品が表示されていること
        $response->assertSee('コーヒーミル');
        $response->assertSee('ミルクフォーマー');

        // 含まれていない商品は表示されないこと
        $response->assertDontSee('エスプレッソマシン');
    }

    public function test_検索状態がマイリストでも保持されている()
    {
        // ユーザーとアイテム作成
        /** @var \App\Models\User $user */
        $user = \App\Models\User::factory()->create();
        $item1 = Item::factory()->create(['name' => 'ドリップポット']);
        $item2 = Item::factory()->create(['name' => 'コーヒーフィルター']);
        $item3 = Item::factory()->create(['name' => 'カップ']);

        // item1, item2 をマイリスト登録（仮に favorites テーブルがある前提）
        $user->favorites()->attach([$item1->id, $item2->id]);

        // ログイン状態でマイリスト検索
        $response = $this->actingAs($user)->get('/?tab=mylist&keyword=コーヒー');

        // 「コーヒー」が含まれるお気に入り商品のみ表示
        $response->assertSee('コーヒーフィルター');
        $response->assertDontSee('ドリップポット');
        $response->assertDontSee('カップ');
    }
}

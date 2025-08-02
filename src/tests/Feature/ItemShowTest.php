<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Item;

use App\Models\Category;
use App\Models\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;



class ItemShowTest extends TestCase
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

    public function test_商品詳細ページで必要な情報が表示される()
    {
        // ユーザー、ブランド、カテゴリを作成
        $user = User::factory()->create();
        $item = Item::factory()->create([
            'user_id' => $user->id,
            'name' => 'iPhone 14',
            'description' => '最新モデルのiPhoneです。',
            'price' => 150000,
            'image_path' => 'dummy.jpg',
            'status' => '良好', // ← 'condition' → 'status' に変更
            'brand_name' => 'Apple', // ← Brandモデルなしで直接設定
            'sold' => false,
        ]);

        $categories = collect([
            Category::factory()->create(['name' => '家電']),
            Category::factory()->create(['name' => 'Apple製品']),
        ]);

        // 商品にカテゴリを紐づけ
        $item->categories()->attach($categories->pluck('id'));

        // コメントを作成
        Comment::factory()->create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'comment' => '素晴らしい商品ですね！',
        ]);

        // ページにアクセス
        $response = $this->get(route('items.show', ['item' => $item->id]));

        // 情報表示確認
        $response->assertStatus(200);
        $response->assertSee('iPhone 14');
        $response->assertSee('Apple'); // ブランド名
        $response->assertSee('家電'); // カテゴリ名
        $response->assertSee('¥150,000');
        $response->assertSee('最新モデルのiPhoneです。');
        $response->assertSee('良好');
        $response->assertSee('素晴らしい商品ですね！');
        $response->assertSee($user->name); // コメントしたユーザー名

        // カテゴリ名が表示されているかチェック
        foreach ($categories as $category) {
            $response->assertSee($category->name);
        }
    }
}

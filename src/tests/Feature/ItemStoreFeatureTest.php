<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use App\Models\User;
use App\Models\Category;
use App\Models\Item;

class ItemStoreFeatureTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_ログインユーザーが商品を正しく出品できる()
    {
        //$this->withoutExceptionHandling(); // ← 追加する

        Storage::fake('public');

        // 1. ユーザーとカテゴリ作成
        /** @var \App\Models\User $user */
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => '家電']);

        // 2. ログイン
        $this->actingAs($user);

        // 3. フェイク画像ファイル作成
        $fakeImage = UploadedFile::fake()->image('dummy.jpg', 100, 100);

        // 4. 商品フォーム入力内容
        $formData = [
            'name' => 'テスト商品',
            'description' => 'これはテスト用の商品です。',
            'price' => 5000,
            'status' => '良好',
            'image' => $fakeImage,
            'categories' => [$category->id],
        ];

        // 5. リクエスト送信
        $response = $this->post('/sell', $formData);

        // 6. リダイレクト確認
        $response->assertRedirect('/');

        // 7. データベース確認
        $this->assertDatabaseHas('items', [
            'name' => 'テスト商品',
            'description' => 'これはテスト用の商品です。',
            'price' => 5000,
            'status' => '良好',
            'user_id' => $user->id,
        ]);

        // 8. アップロードされた画像ファイル名の存在確認
        $item = Item::where('name', 'テスト商品')->first();
        $this->assertNotNull($item);
        $this->assertTrue(Storage::disk('public')->exists($item->image_path));

        // 9. 中間テーブル確認
        $this->assertDatabaseHas('category_item', [
            'item_id' => $item->id,
            'category_id' => $category->id,
        ]);
    }
}

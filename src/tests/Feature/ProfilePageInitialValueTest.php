<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;

class ProfilePageInitialValueTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_プロフィールページに初期値が正しく表示される()
    {
        // 1. ユーザーを作成（プロフィール情報も含む）
        /** @var \App\Models\User $user */
        $user = User::factory()->create([
            'name' => 'テストユーザー',
            'postal_code' => '444-5555',
            'address' => '静岡市葵区柿島4-4',
            'building' => null, // nullでもフォームに空で出ることを想定
        ]);

        // 2. ログイン
        $this->actingAs($user);

        // 3. プロフィール編集ページにアクセス
        $response = $this->get('/mypage/profile');

        // 4. ステータスコード確認
        $response->assertStatus(200);

        // 5. 各初期値の表示確認
        $response->assertSee('テストユーザー');
        $response->assertSee('444-5555');
        $response->assertSee('静岡市葵区柿島4-4');
        // building は null でも空欄になるだけなので、assertSee は不要または任意です
    }
}

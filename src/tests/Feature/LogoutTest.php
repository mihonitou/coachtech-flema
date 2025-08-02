<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;

use Tests\TestCase;
use App\Models\User;

class LogoutTest extends TestCase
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

    public function test_ログイン中のユーザーがログアウトできる()
    {
        // ログイン済みの状態を作成
        /** @var \App\Models\User $user */
        $user = User::factory()->create([
            'email' => 'newuser@example.com',
            'password' => bcrypt('samplepass123'),
        ]);

        // ユーザーとしてログイン状態にする
        $this->actingAs($user);

        // POST /logout を送信
        $response = $this->post('/logout');

        // リダイレクト確認（例：ログアウト後トップページへ）
        $response->assertRedirect('/');

        // ログアウトされていることを確認
        $this->assertGuest();
    }
}

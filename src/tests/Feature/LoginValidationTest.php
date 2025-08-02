<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class LoginValidationTest extends TestCase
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

    public function test_メールアドレスが未入力の場合_バリデーションエラーになる()
    {
        $response = $this->post('/login', [
            'email' => '',
            'password' => 'samplepass123',
        ]);

        $response->assertSessionHasErrors(['email']);
    }
    public function test_パスワードが未入力の場合_バリデーションエラーになる()
    {
        $response = $this->post('/login', [
            'email' => 'newuser@example.com',
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['password']);
    }


    public function test_入力情報が間違っている場合_認証エラーになる()
    {
        // 事前に存在するユーザーを作成
        \App\Models\User::factory()->create([
            'email' => 'newuser@example.com',
            'password' => bcrypt('samplepass123'),
        ]);

        // パスワードが間違っている
        $response = $this->from('/login')->post('/login', [
            'email' => 'newuser@example.com',
            'password' => 'wrongpassword',
        ]);

        // Fortifyでは、emailにエラーを付与する形式
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);
    }

    public function test_正しい情報が入力された場合_ログインに成功する()
    {
        // テスト用ユーザーを作成（パスワードはbcryptで暗号化）
        $user = \App\Models\User::factory()->create([
            'email' => 'newuser@example.com',
            'password' => bcrypt('samplepass123'),
        ]);

        // 正しい情報でログイン試行
        $response = $this->post('/login', [
            'email' => 'newuser@example.com',
            'password' => 'samplepass123',
        ]);

        // ログイン後にホーム（または任意のURL）にリダイレクトされることを確認
        $response->assertRedirect('/'); // 例: トップページにリダイレクト

        // 認証されているか確認
        $this->assertAuthenticatedAs($user);
    }
}

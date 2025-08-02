<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterValidationTest extends TestCase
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

    public function test_名前が未入力の場合_バリデーションエラーになる()
    {
        $response = $this->post('/register', [
            'name' => '',
            'email' => 'newuser@example.com',
            'password' => 'samplepass123',
            'password_confirmation' => 'samplepass123',
        ], [
            'Accept' => 'text/html', // ← 追加：これが超重要
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_メールアドレスが未入力の場合_バリデーションエラーになる()
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => '', // ← 空のまま
            'password' => 'samplepass123',
            'password_confirmation' => 'samplepass123',
        ], [
            'Accept' => 'text/html',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_パスワードが未入力の場合_バリデーションエラーになる()
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'newuser@example.com',
            'password' => '',
            'password_confirmation' => '',
        ], [
            'Accept' => 'text/html', // ← 追加：これが超重要
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_パスワードが7文字以下の場合_バリデーションエラーになる()
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'newuser@example.com',
            'password' => 'short7', // 7文字
            'password_confirmation' => 'short7',
        ], [
            'Accept' => 'text/html',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_パスワードと確認用パスワードが一致しない場合_バリデーションエラーになる()
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'newuser@example.com',
            'password' => 'samplepass123',
            'password_confirmation' => 'differentpass456', // ← 不一致
        ], [
            'Accept' => 'text/html',
        ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_全ての項目が正しく入力されている場合_登録に成功しメール認証画面にリダイレクトされる()
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'newuser@example.com',
            'password' => 'samplepass123',
            'password_confirmation' => 'samplepass123',
        ], [
            'Accept' => 'text/html',
        ]);

        // Fortifyのデフォルト：メール認証画面にリダイレクト
        $response->assertRedirect('/mypage/profile');

        // ユーザーが登録されていることを確認
        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'name' => 'テストユーザー',
        ]);
    }
}

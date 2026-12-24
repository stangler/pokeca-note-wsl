<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RateLimitProxyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $dir = storage_path('framework/testing/fixture-content');
        \Illuminate\Support\Facades\File::deleteDirectory($dir);
        \Illuminate\Support\Facades\File::makeDirectory($dir.'/articles', 0755, true);
        \Illuminate\Support\Facades\File::makeDirectory($dir.'/glossary', 0755, true);
        \Illuminate\Support\Facades\File::copyDirectory(base_path('tests/Fixtures/content/articles'), $dir.'/articles');
        \Illuminate\Support\Facades\File::copyDirectory(base_path('tests/Fixtures/content/glossary'), $dir.'/glossary');
        config(['pokeca.content_path' => $dir]);
    }

    public function test_login_rate_limit_ignores_rotating_x_forwarded_for_and_uses_x_real_ip(): void
    {
        config(['pokeca.admin_password_hash' => Hash::make('correct-password')]);

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->withHeaders([
                'X-Real-IP' => '203.0.113.10',
                'X-Forwarded-For' => "198.51.100.{$i}",
            ])->post('/admin/login', [
                'password' => 'wrong-password',
            ]);

            $res->assertSessionHasErrors('password');
            $this->assertStringContainsString(
                'パスワードが正しくありません。',
                (string) session('errors')->first('password')
            );
        }

        $limited = $this->withHeaders([
            'X-Real-IP' => '203.0.113.10',
            'X-Forwarded-For' => '198.51.100.99',
        ])->post('/admin/login', [
            'password' => 'wrong-password',
        ]);

        $limited->assertSessionHasErrors('password');
        $this->assertStringContainsString(
            'しばらくしてから試してください',
            (string) session('errors')->first('password')
        );
    }

    public function test_comment_rate_limit_ignores_rotating_x_forwarded_for_and_uses_x_real_ip(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $res = $this->withHeaders([
                'X-Real-IP' => '203.0.113.20',
                'X-Forwarded-For' => "198.51.100.{$i}",
            ])->post('/articles/sample-published/comments', [
                'nickname' => 'テスト',
                'body' => "投稿 {$i}",
            ]);

            $res->assertRedirect();
        }

        $limited = $this->withHeaders([
            'X-Real-IP' => '203.0.113.20',
            'X-Forwarded-For' => '198.51.100.99',
        ])->post('/articles/sample-published/comments', [
            'nickname' => 'テスト',
            'body' => '6件目',
        ]);

        $limited->assertSessionHasErrors('body');
        $this->assertStringContainsString(
            'しばらくしてから試してください',
            (string) session('errors')->first('body')
        );
    }
}

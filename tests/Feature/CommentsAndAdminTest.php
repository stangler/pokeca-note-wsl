<?php

namespace Tests\Feature;

use App\Models\Comment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CommentsAndAdminTest extends TestCase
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

    public function test_pending_and_approved_comment_visibility_and_html_escaping(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $res = $this->post('/articles/sample-published/comments', [
            'nickname' => 'テスト太郎',
            'body' => "1行目\n<script>alert(1)</script> https://example.com",
            'credit_ok' => '1',
            'website' => '',
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('comment_status', '数日以内に確認します');

        $comment = Comment::first();
        $this->assertNotNull($comment);
        $this->assertSame('pending', $comment->status);
        $this->assertTrue($comment->credit_ok);
        $this->assertTrue($comment->has_url);

        $pageBefore = $this->get('/articles/sample-published');
        $pageBefore->assertOk();
        $pageBefore->assertDontSee('<script>alert(1)</script>', false);
        $pageBefore->assertDontSee('1行目');

        $comment->update([
            'status' => 'approved',
            'approved_at' => now(),
            'reply' => "返信1\n返信2",
        ]);

        $pageAfter = $this->get('/articles/sample-published');
        $pageAfter->assertOk();
        $pageAfter->assertSee('テスト太郎');
        $pageAfter->assertSee('1行目');
        $pageAfter->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $pageAfter->assertSee('返信1');

        Carbon::setTestNow();
    }

    public function test_cannot_post_to_draft_or_future_article(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $this->post('/articles/sample-draft/comments', [
            'body' => '下書き宛て',
        ])->assertNotFound();

        $this->post('/articles/sample-future/comments', [
            'body' => '未来日宛て',
        ])->assertNotFound();

        $this->assertSame(0, Comment::count());

        Carbon::setTestNow();
    }

    public function test_honeypot_skips_saving(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $res = $this->post('/articles/sample-published/comments', [
            'nickname' => 'bot',
            'body' => 'spam',
            'website' => 'https://spam.example.com',
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('comment_status', '数日以内に確認します');
        $this->assertSame(0, Comment::count());

        Carbon::setTestNow();
    }

    public function test_rate_limit_blocks_after_five_comments(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/articles/sample-published/comments', [
                'body' => "投稿 {$i}",
            ])->assertRedirect();
        }

        $res = $this->post('/articles/sample-published/comments', [
            'body' => '投稿 6',
        ]);
        $res->assertRedirect();
        $res->assertSessionHasErrors('body');
        $this->assertSame(5, Comment::count());

        Carbon::setTestNow();
    }

    public function test_guest_cannot_access_or_mutate_admin_comments(): void
    {
        $comment = Comment::create([
            'article_slug' => 'sample-published',
            'nickname' => '読者',
            'body' => '確認待ち',
            'credit_ok' => false,
            'status' => 'pending',
            'has_url' => false,
        ]);

        $this->get('/admin/comments')->assertRedirect('/admin/login');
        $this->post("/admin/comments/{$comment->id}/approve")->assertRedirect('/admin/login');
        $this->post("/admin/comments/{$comment->id}/hide")->assertRedirect('/admin/login');
        $this->post("/admin/comments/{$comment->id}/reply", ['reply' => 'x'])->assertRedirect('/admin/login');
        $this->delete("/admin/comments/{$comment->id}")->assertRedirect('/admin/login');

        $this->assertSame('pending', $comment->fresh()->status);
    }

    public function test_admin_login_logout_and_moderation_flow(): void
    {
        $plain = 'test-pass-1234';
        config(['pokeca.admin_password_hash' => password_hash($plain, PASSWORD_DEFAULT)]);

        $this->post('/admin/login', ['password' => 'wrong'])
            ->assertSessionHasErrors('password');

        $this->post('/admin/login', ['password' => $plain])
            ->assertRedirect('/admin/comments');

        $comment = Comment::create([
            'article_slug' => 'sample-published',
            'nickname' => '読者',
            'body' => 'https://example.com 含む投稿',
            'credit_ok' => true,
            'status' => 'pending',
            'has_url' => true,
        ]);

        $adminPage = $this->get('/admin/comments');
        $adminPage->assertOk();
        $adminPage->assertSee('未確認: 1件');
        $adminPage->assertSee('URLあり');

        $this->post("/admin/comments/{$comment->id}/approve")->assertRedirect();
        $this->assertSame('approved', $comment->fresh()->status);

        $this->post("/admin/comments/{$comment->id}/reply", ['reply' => '確認しました'])->assertRedirect();
        $this->assertSame('確認しました', $comment->fresh()->reply);

        $this->post("/admin/comments/{$comment->id}/hide")->assertRedirect();
        $this->assertSame('hidden', $comment->fresh()->status);

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->get('/admin/comments')->assertRedirect('/admin/login');
    }
}

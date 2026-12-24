<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Correction;
use App\Models\PageView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CorrectionsViewsExportTest extends TestCase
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

    private function loginAsAdmin(): void
    {
        $this->withSession(['pokeca_admin_authenticated' => true]);
    }

    public function test_guest_cannot_access_admin_corrections_views_or_export(): void
    {
        $this->get('/admin/corrections')->assertRedirect('/admin/login');
        $this->post('/admin/corrections', [
            'article_slug' => 'sample-published',
            'corrected_on' => '2026-12-24',
            'body' => '訂正テスト',
        ])->assertRedirect('/admin/login');
        $this->get('/admin/views')->assertRedirect('/admin/login');
        $this->get('/admin/export')->assertRedirect('/admin/login');
    }

    public function test_credit_name_restrictions_and_comment_deletion_clears_reference(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');
        $this->loginAsAdmin();

        $noCredit = Comment::create([
            'article_slug' => 'sample-published',
            'nickname' => '太郎',
            'body' => 'credit_ok false',
            'credit_ok' => false,
            'status' => 'approved',
            'has_url' => false,
        ]);

        $this->post('/admin/corrections', [
            'article_slug' => 'sample-published',
            'corrected_on' => '2026-12-24',
            'body' => 'クレジット不可テスト',
            'comment_id' => $noCredit->id,
            'use_credit' => '1',
        ])->assertSessionHasErrors('credit_name');

        $otherArticle = Comment::create([
            'article_slug' => 'other-article',
            'nickname' => '花子',
            'body' => '別記事',
            'credit_ok' => true,
            'status' => 'approved',
            'has_url' => false,
        ]);

        $this->post('/admin/corrections', [
            'article_slug' => 'sample-published',
            'corrected_on' => '2026-12-24',
            'body' => '別記事コメントテスト',
            'comment_id' => $otherArticle->id,
            'use_credit' => '1',
        ])->assertSessionHasErrors('comment_id');

        $okComment = Comment::create([
            'article_slug' => 'sample-published',
            'nickname' => '次郎',
            'body' => 'credit_ok true',
            'credit_ok' => true,
            'status' => 'approved',
            'has_url' => false,
        ]);

        $this->post('/admin/corrections', [
            'article_slug' => 'sample-published',
            'corrected_on' => '2026-12-24',
            'body' => '正しい訂正',
            'comment_id' => $okComment->id,
            'use_credit' => '1',
        ])->assertRedirect('/admin/corrections');

        $correction = Correction::first();
        $this->assertNotNull($correction);
        $this->assertSame($okComment->id, $correction->comment_id);
        $this->assertSame('次郎', $correction->credit_name);

        $this->delete("/admin/comments/{$okComment->id}")->assertRedirect();

        $fresh = $correction->fresh();
        $this->assertNotNull($fresh);
        $this->assertNull($fresh->comment_id);
        $this->assertNull($fresh->credit_name);

        Carbon::setTestNow();
    }

    public function test_unpublished_article_corrections_are_hidden(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        Correction::create([
            'article_slug' => 'sample-published',
            'corrected_on' => '2026-12-24',
            'body' => '公開記事の訂正内容',
        ]);
        Correction::create([
            'article_slug' => 'sample-draft',
            'corrected_on' => '2026-12-24',
            'body' => '下書き記事の訂正内容',
        ]);
        Correction::create([
            'article_slug' => 'sample-future',
            'corrected_on' => '2026-12-24',
            'body' => '未来記事の訂正内容',
        ]);

        $list = $this->get('/corrections');
        $list->assertOk();
        $list->assertSee('公開記事の訂正内容');
        $list->assertDontSee('下書き記事の訂正内容');
        $list->assertDontSee('未来記事の訂正内容');

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('公開記事の訂正内容');
        $home->assertDontSee('下書き記事の訂正内容');

        Carbon::setTestNow();
    }

    public function test_page_views_increment_and_exclude_admin_and_bots(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $this->get('/articles/sample-published', ['User-Agent' => 'Mozilla/5.0'])->assertOk();
        $this->get('/articles/sample-published', ['User-Agent' => 'Mozilla/5.0'])->assertOk();
        $this->get('/articles/sample-published', ['User-Agent' => 'Googlebot/2.1'])->assertOk();

        $this->loginAsAdmin();
        $this->get('/articles/sample-published', ['User-Agent' => 'Mozilla/5.0'])->assertOk();

        $pv = PageView::where('article_slug', 'sample-published')
            ->whereDate('viewed_on', '2026-12-24')
            ->first();
        $this->assertNotNull($pv);
        $this->assertSame(2, $pv->count);

        $viewsPage = $this->get('/admin/views');
        $viewsPage->assertOk();
        $viewsPage->assertSee('sample-published: 2回');

        Carbon::setTestNow();
    }

    public function test_admin_export_returns_comments_and_corrections_json(): void
    {
        Comment::create([
            'article_slug' => 'sample-published',
            'nickname' => '控太郎',
            'body' => '控えテスト投稿',
            'credit_ok' => false,
            'status' => 'pending',
            'has_url' => false,
        ]);
        Correction::create([
            'article_slug' => 'sample-published',
            'corrected_on' => '2026-12-24',
            'body' => '控えテスト訂正',
        ]);

        $this->loginAsAdmin();
        $res = $this->get('/admin/export');
        $res->assertOk();
        $content = $res->streamedContent();
        $data = json_decode($content, true);

        $this->assertIsArray($data);
        $this->assertCount(1, $data['comments']);
        $this->assertCount(1, $data['corrections']);
        $this->assertSame('控えテスト投稿', $data['comments'][0]['body']);
        $this->assertSame('控えテスト訂正', $data['corrections'][0]['body']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Correction;
use App\Support\ContentRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ContentPagesTest extends TestCase
{
    use RefreshDatabase;

    private string $fixtureContentPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtureContentPath = storage_path('framework/testing/fixture-content');
        File::deleteDirectory($this->fixtureContentPath);
        File::makeDirectory($this->fixtureContentPath.'/articles', 0755, true);
        File::makeDirectory($this->fixtureContentPath.'/glossary', 0755, true);
        File::makeDirectory($this->fixtureContentPath.'/pages', 0755, true);
        File::copyDirectory(base_path('tests/Fixtures/content/articles'), $this->fixtureContentPath.'/articles');
        File::copyDirectory(base_path('tests/Fixtures/content/glossary'), $this->fixtureContentPath.'/glossary');
        File::copyDirectory(base_path('content/pages'), $this->fixtureContentPath.'/pages');

        config(['pokeca.content_path' => $this->fixtureContentPath]);
    }

    public function test_home_and_articles_list_exclude_draft_and_future_and_filter_pillar(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('ポケカ素人の勉強ノート');
        $home->assertSee('非公式のファンサイトです');
        $home->assertSee('/privacy', false);
        $home->assertSee('/corrections', false);
        $home->assertSee('公開中の見本記事');
        $home->assertDontSee('下書きの見本記事');
        $home->assertDontSee('未来公開の見本記事');

        $all = $this->get('/articles');
        $all->assertOk();
        $all->assertSee('公開中の見本記事');
        $all->assertDontSee('下書きの見本記事');
        $all->assertDontSee('未来公開の見本記事');

        $pillar1 = $this->get('/articles?pillar=1');
        $pillar1->assertOk();
        $pillar1->assertSee('公開中の見本記事');

        $pillar2 = $this->get('/articles?pillar=2');
        $pillar2->assertOk();
        $pillar2->assertDontSee('公開中の見本記事');

        Carbon::setTestNow();
    }

    public function test_article_detail_glossary_links_and_404(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $res = $this->get('/articles/sample-published');
        $res->assertOk();
        $res->assertSee('/glossary#', false);
        $res->assertSee('デッキ');
        $res->assertSee('サイド');

        $this->get('/articles/sample-draft')->assertNotFound();
        $this->get('/articles/sample-future')->assertNotFound();
        $this->get('/articles/non-existent')->assertNotFound();

        Carbon::setTestNow();
    }

    public function test_glossary_orders_by_reading_and_filters_related_articles(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $res = $this->get('/glossary');
        $res->assertOk();
        $res->assertSee('サイド');
        $res->assertSee('デッキ');
        $this->assertLessThan(
            strpos($res->getContent(), 'デッキ'),
            strpos($res->getContent(), 'サイド')
        );
        $res->assertSee('公開中の見本記事');

        Carbon::setTestNow();
    }

    public function test_empty_articles_do_not_error_on_home_and_index(): void
    {
        File::deleteDirectory($this->fixtureContentPath.'/articles');
        File::makeDirectory($this->fixtureContentPath.'/articles', 0755, true);

        $this->get('/')->assertOk()->assertSee('ポケカ素人の勉強ノート');
        $this->get('/articles')->assertOk()->assertSee('ポケカ素人の勉強ノート');
    }

    public function test_about_and_privacy_and_contact_form_url(): void
    {
        config(['pokeca.contact_form_url' => null]);
        $this->get('/about')->assertOk()->assertSee('stangler')->assertDontSee('連絡フォーム');
        $this->get('/privacy')->assertOk()->assertSee('外部の解析サービスと広告は使わない')->assertDontSee('連絡フォーム');

        config(['pokeca.contact_form_url' => 'https://example.com/contact']);
        $this->get('/about')->assertOk()->assertSee('https://example.com/contact');
        $this->get('/privacy')->assertOk()->assertSee('https://example.com/contact');
    }

    public function test_public_pages_show_site_name_and_unofficial_footer(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        foreach (['/', '/articles', '/articles/sample-published', '/glossary', '/corrections', '/about', '/privacy'] as $path) {
            $res = $this->get($path);
            $res->assertOk();
            $res->assertSee('ポケカ素人の勉強ノート');
            $res->assertSee('非公式のファンサイトです');
        }

        Carbon::setTestNow();
    }

    public function test_corrections_index_hides_unpublished_article_corrections(): void
    {
        Correction::create([
            'article_slug' => 'sample-published',
            'corrected_on' => '2026-12-24',
            'body' => '公開記事の訂正',
        ]);
        Correction::create([
            'article_slug' => 'sample-draft',
            'corrected_on' => '2026-12-24',
            'body' => '下書きの見本記事の訂正',
        ]);

        $res = $this->get('/corrections');
        $res->assertOk();
        $res->assertSee('公開記事の訂正');
        $res->assertDontSee('下書きの見本記事の訂正');
    }
}

<?php

namespace Tests\Feature;

use App\Support\ContentRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ContentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_articles_list_exclude_draft_and_future_and_filter_pillar(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('公開中の見本記事');
        $home->assertSee('ポケモンとは何か');
        $home->assertDontSee('下書きの見本記事');
        $home->assertDontSee('未来公開の見本記事');

        $list = $this->get('/articles');
        $list->assertOk();
        $list->assertSee('用語集');
        $list->assertSee('1: ポケモンとは何か');
        $list->assertSee('5: 勉強記録');
        $list->assertSee('公開中の見本記事');
        $list->assertDontSee('下書きの見本記事');
        $list->assertDontSee('未来公開の見本記事');

        $filtered = $this->get('/articles?pillar=1');
        $filtered->assertOk();
        $filtered->assertSee('公開中の見本記事');

        $emptyPillar = $this->get('/articles?pillar=2');
        $emptyPillar->assertOk();
        $emptyPillar->assertDontSee('公開中の見本記事');

        Carbon::setTestNow();
    }

    public function test_article_detail_glossary_links_and_404(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $ok = $this->get('/articles/sample-published');
        $ok->assertOk();
        $ok->assertSee('表示確認用の見本');
        $ok->assertSee('公開日: 2026-12-01');
        $ok->assertSee('最終確認日: 2026-12-01');
        $ok->assertSee('テスト参照元');
        $ok->assertSee('/glossary#'.rawurlencode('デッキ'), false);
        $ok->assertSee('/glossary#'.rawurlencode('サイド'), false);
        $ok->assertSee('見本未登録');
        $ok->assertDontSee('[[見本未登録]]');
        $ok->assertSee('<code>[[デッキ]]</code>', false);

        $this->get('/articles/sample-draft')->assertNotFound();
        $this->get('/articles/sample-future')->assertNotFound();
        $this->get('/articles/non-existent-slug')->assertNotFound();

        Carbon::setTestNow();
    }

    public function test_glossary_orders_by_reading_and_filters_related_articles(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $res = $this->get('/glossary');
        $res->assertOk();
        $res->assertSee('id="サイド"', false);
        $res->assertSee('id="デッキ"', false);
        $res->assertSee('表示確認用の見本');
        $res->assertSee('公開中の見本記事');
        $res->assertDontSee('下書きの見本記事');
        $res->assertDontSee('未来公開の見本記事');

        $posSide = strpos($res->getContent(), 'id="サイド"');
        $posDeck = strpos($res->getContent(), 'id="デッキ"');
        $this->assertNotFalse($posSide);
        $this->assertNotFalse($posDeck);
        $this->assertLessThan($posDeck, $posSide);

        Carbon::setTestNow();
    }

    public function test_published_articles_have_no_unexpected_unregistered_glossary_terms(): void
    {
        Carbon::setTestNow('2026-12-24 12:00:00');

        $allowed = ['見本未登録'];
        $repo = new ContentRepository(base_path('content'));
        $unexpected = [];

        foreach ($repo->publishedArticles() as $article) {
            foreach ($article['unregistered_terms'] as $term) {
                if (! in_array($term, $allowed, true)) {
                    $unexpected[] = $article['slug'].':'.$term;
                }
            }
        }

        $this->assertSame([], $unexpected);

        Carbon::setTestNow();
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
}

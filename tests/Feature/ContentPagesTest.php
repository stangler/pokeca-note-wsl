<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class ContentPagesTest extends TestCase
{
    public function test_home_and_articles_list_exclude_draft_and_future(): void
    {
        Carbon::setTestNow('2026-12-23 12:00:00');

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('公開中の見本記事');
        $home->assertDontSee('下書きの見本記事');
        $home->assertDontSee('未来公開の見本記事');

        $list = $this->get('/articles');
        $list->assertOk();
        $list->assertSee('公開中の見本記事');
        $list->assertDontSee('下書きの見本記事');
        $list->assertDontSee('未来公開の見本記事');

        $filtered = $this->get('/articles?pillar=1');
        $filtered->assertOk();
        $filtered->assertSee('公開中の見本記事');

        $emptyPillar = $this->get('/articles?pillar=2');
        $emptyPillar->assertOk();
        $emptyPillar->assertDontSee('下書きの見本記事');

        Carbon::setTestNow();
    }

    public function test_article_detail_and_404_for_draft_and_future(): void
    {
        Carbon::setTestNow('2026-12-23 12:00:00');

        $ok = $this->get('/articles/sample-published');
        $ok->assertOk();
        $ok->assertSee('表示確認用の見本');
        $ok->assertSee('公開日: 2026-12-01');
        $ok->assertSee('最終確認日: 2026-12-01');
        $ok->assertSee('テスト参照元');

        $this->get('/articles/sample-draft')->assertNotFound();
        $this->get('/articles/sample-future')->assertNotFound();

        Carbon::setTestNow();
    }

    public function test_about_and_privacy_and_contact_form_url(): void
    {
        config(['pokeca.contact_form_url' => null]);
        $this->get('/about')->assertOk()->assertSee('stangler')->assertDontSee('連絡フォーム');
        $this->get('/privacy')->assertOk()->assertSee('アクセス解析や広告は使っていない')->assertDontSee('連絡フォーム');

        config(['pokeca.contact_form_url' => 'https://example.com/contact']);
        $this->get('/about')->assertOk()->assertSee('https://example.com/contact');
        $this->get('/privacy')->assertOk()->assertSee('https://example.com/contact');
    }
}

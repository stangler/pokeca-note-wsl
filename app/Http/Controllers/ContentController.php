<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Correction;
use App\Models\PageView;
use App\Support\ContentRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ContentController extends Controller
{
    private function repo(): ContentRepository
    {
        return new ContentRepository((string) (config('pokeca.content_path') ?: base_path('content')));
    }

    /**
     * @return array<int, string>
     */
    private function pillars(): array
    {
        return config('pokeca.pillars', []);
    }

    public function home(): View
    {
        $repo = $this->repo();
        $published = $repo->publishedArticles();
        $articles = array_slice($published, 0, 5);

        $publishedBySlug = [];
        foreach ($published as $article) {
            $publishedBySlug[(string) $article['slug']] = $article;
        }

        $recentCorrections = Correction::orderByDesc('corrected_on')
            ->orderByDesc('id')
            ->get()
            ->filter(static fn (Correction $c): bool => isset($publishedBySlug[$c->article_slug]))
            ->take(5)
            ->values();

        return view('home', [
            'articles' => $articles,
            'pillars' => $this->pillars(),
            'recentCorrections' => $recentCorrections,
            'publishedBySlug' => $publishedBySlug,
        ]);
    }

    public function index(Request $request): View
    {
        $pillarRaw = $request->query('pillar');
        $pillar = null;
        if ($pillarRaw !== null && $pillarRaw !== '') {
            $parsed = filter_var($pillarRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
            if ($parsed === false) {
                abort(404);
            }
            $pillar = $parsed;
        }

        $all = $this->repo()->publishedArticles($pillar);
        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $total = count($all);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $items = array_slice($all, ($page - 1) * $perPage, $perPage);

        return view('articles.index', [
            'articles' => $items,
            'pillar' => $pillar,
            'pillars' => $this->pillars(),
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        if (! preg_match('/\A[a-z0-9-]+\z/', $slug)) {
            abort(404);
        }

        $article = $this->repo()->findPublishedArticle($slug);
        if ($article === null) {
            abort(404);
        }

        $this->recordPageView($request, $slug);

        $comments = Comment::where('article_slug', $slug)
            ->where('status', 'approved')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $corrections = Correction::where('article_slug', $slug)
            ->orderByDesc('corrected_on')
            ->orderByDesc('id')
            ->get();

        return view('articles.show', [
            'article' => $article,
            'pillars' => $this->pillars(),
            'comments' => $comments,
            'corrections' => $corrections,
            'contactFormUrl' => config('pokeca.contact_form_url'),
        ]);
    }

    public function glossary(): View
    {
        return view('glossary.index', [
            'terms' => $this->repo()->glossaryTerms(),
        ]);
    }

    public function corrections(): View
    {
        $publishedBySlug = [];
        foreach ($this->repo()->publishedArticles() as $article) {
            $publishedBySlug[(string) $article['slug']] = $article;
        }

        $corrections = Correction::orderByDesc('corrected_on')
            ->orderByDesc('id')
            ->get()
            ->filter(static fn (Correction $c): bool => isset($publishedBySlug[$c->article_slug]))
            ->values();

        return view('corrections.index', [
            'corrections' => $corrections,
            'publishedBySlug' => $publishedBySlug,
        ]);
    }

    public function about(): View
    {
        $page = $this->repo()->page('about');
        if ($page === null) {
            abort(404);
        }

        return view('pages.show', [
            'page' => $page,
            'contactFormUrl' => config('pokeca.contact_form_url'),
        ]);
    }

    public function privacy(): View
    {
        $page = $this->repo()->page('privacy');
        if ($page === null) {
            abort(404);
        }

        return view('pages.show', [
            'page' => $page,
            'contactFormUrl' => config('pokeca.contact_form_url'),
        ]);
    }

    private function recordPageView(Request $request, string $slug): void
    {
        if ($request->session()->get('pokeca_admin_authenticated', false)) {
            return;
        }

        $ua = (string) $request->userAgent();
        if ($this->isBotUserAgent($ua)) {
            return;
        }

        $viewedOn = Carbon::now('Asia/Tokyo')->toDateString();

        DB::table('page_views')->upsert(
            [[
                'article_slug' => $slug,
                'viewed_on' => $viewedOn,
                'count' => 1,
            ]],
            ['article_slug', 'viewed_on'],
            ['count' => DB::raw('count + 1')]
        );
    }

    private function isBotUserAgent(string $ua): bool
    {
        if ($ua === '') {
            return false;
        }

        return (bool) preg_match(
            '/(bot|crawl|spider|slurp|mediapartners|facebookexternalhit|bytespider|gptbot|claudebot|perplexitybot)/i',
            $ua
        );
    }
}

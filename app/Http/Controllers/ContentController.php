<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Support\ContentRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentController extends Controller
{
    private function repo(): ContentRepository
    {
        return new ContentRepository(base_path('content'));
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
        $articles = array_slice($this->repo()->publishedArticles(), 0, 5);

        return view('home', [
            'articles' => $articles,
            'pillars' => $this->pillars(),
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

    public function show(string $slug): View
    {
        if (! preg_match('/\A[a-z0-9-]+\z/', $slug)) {
            abort(404);
        }

        $article = $this->repo()->findPublishedArticle($slug);
        if ($article === null) {
            abort(404);
        }

        $comments = Comment::where('article_slug', $slug)
            ->where('status', 'approved')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return view('articles.show', [
            'article' => $article,
            'pillars' => $this->pillars(),
            'comments' => $comments,
            'contactFormUrl' => config('pokeca.contact_form_url'),
        ]);
    }

    public function glossary(): View
    {
        return view('glossary.index', [
            'terms' => $this->repo()->glossaryTerms(),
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
}

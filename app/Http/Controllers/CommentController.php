<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Support\ClientIp;
use App\Support\ContentRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class CommentController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        if (! preg_match('/\A[a-z0-9-]+\z/', $slug)) {
            abort(404);
        }

        $repo = new ContentRepository((string) (config('pokeca.content_path') ?: base_path('content')));
        if ($repo->findPublishedArticle($slug) === null) {
            abort(404);
        }

        $ipHash = hash('sha256', ClientIp::resolve($request).'|'.(string) config('app.key'));
        $rateKey = 'comment-submit:'.$ipHash;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return back()
                ->withInput()
                ->withErrors(['body' => 'しばらくしてから試してください（投稿回数の上限に達しました）。']);
        }

        $validated = $request->validate([
            'nickname' => ['nullable', 'string', 'max:30'],
            'body' => ['required', 'string', 'max:1000'],
            'credit_ok' => ['nullable', 'boolean'],
            'website' => ['nullable', 'string', 'max:200'],
        ]);

        if (trim((string) ($validated['website'] ?? '')) !== '') {
            RateLimiter::hit($rateKey, 600);

            return back()->with('comment_status', '数日以内に確認します');
        }

        $nickname = trim((string) ($validated['nickname'] ?? ''));
        $nickname = $nickname === '' ? null : $nickname;
        $body = trim((string) $validated['body']);
        $creditOk = $request->boolean('credit_ok');
        $hasUrl = $this->containsUrl((string) $nickname.' '.$body);

        Comment::create([
            'article_slug' => $slug,
            'nickname' => $nickname,
            'body' => $body,
            'credit_ok' => $creditOk,
            'status' => 'pending',
            'has_url' => $hasUrl,
            'reply' => null,
            'approved_at' => null,
        ]);

        RateLimiter::hit($rateKey, 600);

        return back()->with('comment_status', '数日以内に確認します');
    }

    private function containsUrl(string $text): bool
    {
        return (bool) preg_match('#(?:https?://|www\.)\S+#iu', $text);
    }
}

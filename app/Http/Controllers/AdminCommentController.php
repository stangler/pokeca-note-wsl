<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Support\ClientIp;
use App\Models\Correction;
use App\Models\PageView;
use App\Support\ContentRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCommentController extends Controller
{
    public function showLogin(): View
    {
        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $ipHash = hash('sha256', ClientIp::resolve($request).'|'.(string) config('app.key'));
        $rateKey = 'admin-login:'.$ipHash;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return back()->withErrors([
                'password' => 'しばらくしてから試してください（ログイン試行回数の上限に達しました）。',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $hash = (string) config('pokeca.admin_password_hash', '');
        if ($hash === '' || ! password_verify($validated['password'], $hash)) {
            RateLimiter::hit($rateKey, 600);

            return back()->withErrors([
                'password' => 'パスワードが正しくありません。',
            ]);
        }

        RateLimiter::clear($rateKey);
        $request->session()->regenerate();
        $request->session()->put('pokeca_admin_authenticated', true);

        return redirect()->route('admin.comments.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('pokeca_admin_authenticated');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function index(Request $request): View
    {
        $pendingCount = Comment::where('status', 'pending')->count();
        $comments = Comment::orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.comments.index', [
            'comments' => $comments,
            'pendingCount' => $pendingCount,
        ]);
    }

    public function approve(Comment $comment): RedirectResponse
    {
        $comment->update([
            'status' => 'approved',
            'approved_at' => $comment->approved_at ?? now(),
        ]);

        return back()->with('admin_status', '承認しました。');
    }

    public function hide(Comment $comment): RedirectResponse
    {
        $comment->update([
            'status' => 'hidden',
        ]);

        return back()->with('admin_status', '非表示にしました。');
    }

    public function reply(Request $request, Comment $comment): RedirectResponse
    {
        $validated = $request->validate([
            'reply' => ['nullable', 'string', 'max:1000'],
        ]);

        $reply = trim((string) ($validated['reply'] ?? ''));
        $comment->update([
            'reply' => $reply === '' ? null : $reply,
        ]);

        return back()->with('admin_status', '返信を保存しました。');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return back()->with('admin_status', '削除しました。');
    }

    public function correctionsIndex(Request $request): View
    {
        $fromComment = null;
        $commentIdRaw = $request->query('from_comment');
        if ($commentIdRaw !== null && $commentIdRaw !== '') {
            $fromComment = Comment::find((int) $commentIdRaw);
        }

        $editing = null;
        $editIdRaw = $request->query('edit');
        if ($editIdRaw !== null && $editIdRaw !== '') {
            $editing = Correction::find((int) $editIdRaw);
        }

        $corrections = Correction::orderByDesc('corrected_on')
            ->orderByDesc('id')
            ->paginate(20);

        $comments = Comment::orderByDesc('id')->limit(100)->get();

        return view('admin.corrections.index', [
            'corrections' => $corrections,
            'comments' => $comments,
            'fromComment' => $fromComment,
            'editing' => $editing,
        ]);
    }

    public function storeCorrection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'article_slug' => ['required', 'string', 'max:120', 'regex:/\A[a-z0-9-]+\z/'],
            'corrected_on' => ['required', 'date'],
            'body' => ['required', 'string', 'max:2000'],
            'comment_id' => ['nullable', 'integer', 'exists:comments,id'],
            'use_credit' => ['nullable', 'boolean'],
        ]);

        [$commentId, $creditName] = $this->resolveCommentCredit(
            $validated['article_slug'],
            isset($validated['comment_id']) ? (int) $validated['comment_id'] : null,
            $request->boolean('use_credit')
        );

        Correction::create([
            'article_slug' => $validated['article_slug'],
            'corrected_on' => $validated['corrected_on'],
            'body' => trim($validated['body']),
            'comment_id' => $commentId,
            'credit_name' => $creditName,
        ]);

        return redirect()->route('admin.corrections.index')
            ->with('admin_status', '訂正の記録を登録しました。');
    }

    public function updateCorrection(Request $request, Correction $correction): RedirectResponse
    {
        $validated = $request->validate([
            'article_slug' => ['required', 'string', 'max:120', 'regex:/\A[a-z0-9-]+\z/'],
            'corrected_on' => ['required', 'date'],
            'body' => ['required', 'string', 'max:2000'],
            'comment_id' => ['nullable', 'integer', 'exists:comments,id'],
            'use_credit' => ['nullable', 'boolean'],
        ]);

        [$commentId, $creditName] = $this->resolveCommentCredit(
            $validated['article_slug'],
            isset($validated['comment_id']) ? (int) $validated['comment_id'] : null,
            $request->boolean('use_credit')
        );

        $correction->update([
            'article_slug' => $validated['article_slug'],
            'corrected_on' => $validated['corrected_on'],
            'body' => trim($validated['body']),
            'comment_id' => $commentId,
            'credit_name' => $creditName,
        ]);

        return redirect()->route('admin.corrections.index')
            ->with('admin_status', '訂正の記録を更新しました。');
    }

    public function viewsIndex(): View
    {
        $rows = PageView::orderByDesc('viewed_on')
            ->orderBy('article_slug')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $slug = (string) $row->article_slug;
            $totals[$slug] = ($totals[$slug] ?? 0) + (int) $row->count;
        }

        return view('admin.views.index', [
            'rows' => $rows,
            'totals' => $totals,
        ]);
    }

    public function export(): StreamedResponse
    {
        $payload = [
            'exported_at' => now()->toIso8601String(),
            'comments' => Comment::orderBy('id')->get()->toArray(),
            'corrections' => Correction::orderBy('id')->get()->toArray(),
        ];

        return response()->streamDownload(static function () use ($payload): void {
            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }, 'pokeca-backup-'.now()->format('Y-m-d').'.json', [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: ?int, 1: ?string}
     */
    private function resolveCommentCredit(string $articleSlug, ?int $commentId, bool $useCredit): array
    {
        if ($commentId === null) {
            if ($useCredit) {
                throw ValidationException::withMessages([
                    'credit_name' => '元の投稿が指定されていないため、クレジットは入れられません。',
                ]);
            }

            return [null, null];
        }

        $comment = Comment::find($commentId);
        if ($comment === null || $comment->article_slug !== $articleSlug) {
            throw ValidationException::withMessages([
                'comment_id' => '同じ記事の投稿だけを指定できます。',
            ]);
        }

        if (! $useCredit) {
            return [$comment->id, null];
        }

        $nickname = trim((string) ($comment->nickname ?? ''));
        if (! $comment->credit_ok || $nickname === '') {
            throw ValidationException::withMessages([
                'credit_name' => 'credit_ok が有効でニックネームがある場合だけ、クレジットを入れられます。',
            ]);
        }

        return [$comment->id, $nickname];
    }
}

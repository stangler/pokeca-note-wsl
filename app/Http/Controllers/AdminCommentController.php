<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AdminCommentController extends Controller
{
    public function showLogin(): View
    {
        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $ipHash = hash('sha256', (string) $request->ip().'|'.(string) config('app.key'));
        $rateKey = 'admin-login:'.$ipHash;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return back()->withErrors([
                'password' => 'ログイン試行回数の上限（10分に5回）に達しました。しばらくしてからお試しください。',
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
}

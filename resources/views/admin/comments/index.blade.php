@extends('layouts.app', ['title' => '投稿管理 - ポケカ素人の勉強ノート'])

@section('content')
  <h1>投稿管理</h1>

  <p class="meta">
    未確認: {{ $pendingCount }}件 /
    <a href="{{ route('admin.corrections.index') }}">訂正の記録管理</a> /
    <a href="{{ route('admin.views.index') }}">表示回数</a> /
    <a href="{{ route('admin.export') }}">JSON控え保存</a>
  </p>

  <form method="POST" action="{{ route('admin.logout') }}">
    @csrf
    <button type="submit">ログアウト</button>
  </form>

  @if (session('admin_status'))
    <p role="status">{{ session('admin_status') }}</p>
  @endif

  @if ($comments->isEmpty())
    <p>投稿なし。</p>
  @else
    <ul class="article-list">
      @foreach ($comments as $comment)
        <li class="article-item">
          <div class="meta">
            #{{ $comment->id }} / 記事: {{ $comment->article_slug }} /
            状態: {{ $comment->status }} /
            ニックネーム: {{ $comment->nickname ?: '匿名' }} /
            credit_ok: {{ $comment->credit_ok ? '可' : '不可' }}
            @if ($comment->has_url)
              / <strong>URLあり</strong>
            @endif
            / <a href="{{ route('admin.corrections.index', ['from_comment' => $comment->id]) }}">この投稿を元に訂正を登録</a>
          </div>

          <p style="white-space: pre-line;">{{ $comment->body }}</p>

          <form method="POST" action="{{ route('admin.comments.approve', $comment) }}" style="display:inline;">
            @csrf
            <button type="submit">承認</button>
          </form>

          <form method="POST" action="{{ route('admin.comments.hide', $comment) }}" style="display:inline;">
            @csrf
            <button type="submit">非表示</button>
          </form>

          <form method="POST" action="{{ route('admin.comments.reply', $comment) }}" style="margin-top:8px;">
            @csrf
            <label for="reply-{{ $comment->id }}">返信</label><br>
            <textarea id="reply-{{ $comment->id }}" name="reply" rows="2">{{ old('reply', $comment->reply) }}</textarea><br>
            <button type="submit">返信保存</button>
          </form>

          <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}" onsubmit="return confirm('この投稿を削除しますか？');" style="margin-top:8px;">
            @csrf
            @method('DELETE')
            <button type="submit">削除</button>
          </form>
        </li>
      @endforeach
    </ul>

    {{ $comments->links() }}
  @endif
@endsection

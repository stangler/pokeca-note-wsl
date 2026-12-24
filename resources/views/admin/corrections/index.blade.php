@extends('layouts.app', ['title' => '訂正の記録管理 - ポケカ素人の勉強ノート'])

@section('content')
  <h1>訂正の記録管理</h1>

  <p class="meta">
    <a href="{{ route('admin.comments.index') }}">投稿管理</a> /
    <a href="{{ route('admin.views.index') }}">表示回数</a> /
    <a href="{{ route('admin.export') }}">JSON控え保存</a>
  </p>

  @if (session('admin_status'))
    <p role="status">{{ session('admin_status') }}</p>
  @endif

  @if ($errors->any())
    <ul role="alert">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  @endif

  @php
    $target = $editing;
    $formAction = $target ? route('admin.corrections.update', $target) : route('admin.corrections.store');
    $defaultSlug = old('article_slug', $target?->article_slug ?? $fromComment?->article_slug ?? '');
    $defaultDate = old('corrected_on', optional($target?->corrected_on)->format('Y-m-d') ?? now('Asia/Tokyo')->toDateString());
    $defaultBody = old('body', $target?->body ?? '');
    $defaultCommentId = old('comment_id', $target?->comment_id ?? $fromComment?->id ?? '');
    $defaultUseCredit = (bool) old('use_credit', $target?->credit_name !== null);
  @endphp

  <h2>{{ $target ? '訂正の記録を修正 (#'.$target->id.')' : '訂正の記録を登録' }}</h2>
  <form method="POST" action="{{ $formAction }}">
    @csrf
    @if ($target)
      @method('PUT')
    @endif

    <p>
      <label for="article_slug">記事スラッグ</label><br>
      <input id="article_slug" name="article_slug" type="text" value="{{ $defaultSlug }}" required>
    </p>

    <p>
      <label for="corrected_on">訂正日</label><br>
      <input id="corrected_on" name="corrected_on" type="date" value="{{ $defaultDate }}" required>
    </p>

    <p>
      <label for="comment_id">元の投稿ID（任意・同じ記事の投稿のみ）</label><br>
      <input id="comment_id" name="comment_id" type="number" value="{{ $defaultCommentId }}">
    </p>

    <p>
      <label>
        <input type="checkbox" name="use_credit" value="1" @checked($defaultUseCredit)>
        元の投稿のニックネームをクレジットに使う（credit_ok が有効でニックネームがある場合のみ）
      </label>
    </p>

    <p>
      <label for="body">訂正内容</label><br>
      <textarea id="body" name="body" rows="4" required>{{ $defaultBody }}</textarea>
    </p>

    <button type="submit">{{ $target ? '更新する' : '登録する' }}</button>
  </form>

  <h2>一覧</h2>
  @if ($corrections->isEmpty())
    <p>訂正の記録なし。</p>
  @else
    <ul class="article-list">
      @foreach ($corrections as $correction)
        <li class="article-item">
          <div class="meta">
            #{{ $correction->id }} / {{ optional($correction->corrected_on)->format('Y-m-d') }} /
            記事: {{ $correction->article_slug }} /
            投稿ID: {{ $correction->comment_id ?? 'なし' }} /
            クレジット: {{ $correction->credit_name ?? 'なし' }} /
            <a href="{{ route('admin.corrections.index', ['edit' => $correction->id]) }}">修正</a>
          </div>
          <p style="white-space: pre-line;">{{ $correction->body }}</p>
        </li>
      @endforeach
    </ul>

    {{ $corrections->links() }}
  @endif
@endsection

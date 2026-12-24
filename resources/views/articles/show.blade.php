@extends('layouts.app', ['title' => $article['title'] . ' - ポケカ素人の勉強ノート'])

@section('content')
  <article>
    <h1>{{ $article['title'] }}</h1>
    <p class="meta">公開日: {{ $article['published_on'] }} / 最終確認日: {{ $article['checked_on'] }} / 柱: {{ $pillars[$article['pillar']] ?? $article['pillar'] }}</p>

    <div>{!! $article['html'] !!}</div>

    @if ($article['sources'] !== [])
      <h2>参照元</h2>
      <ul>
        @foreach ($article['sources'] as $source)
          <li><a href="{{ $source['url'] }}">{{ $source['name'] }}</a></li>
        @endforeach
      </ul>
    @endif
  </article>


  @if ($corrections->isNotEmpty())
    <section aria-label="この内容の訂正">
      <h2>この内容の訂正</h2>
      <ul class="article-list">
        @foreach ($corrections as $correction)
          <li class="article-item">
            <div class="meta">
              {{ optional($correction->corrected_on)->format("Y-m-d") }}
              @if ($correction->credit_name)
                / 情報提供: {{ $correction->credit_name }}
              @endif
            </div>
            <p style="white-space: pre-line;">{{ $correction->body }}</p>
          </li>
        @endforeach
      </ul>
    </section>
  @endif
  <section aria-label="読者からのコメント">
    <h2>コメント・つっこみ</h2>
    @if ($comments->isEmpty())
      <p>承認済みの投稿なし。</p>
    @else
      <ul class="article-list">
        @foreach ($comments as $comment)
          <li class="article-item">
            <div class="meta">
              {{ $comment->nickname ?: '匿名' }} / {{ optional($comment->created_at)->format('Y-m-d H:i') }}
            </div>
            <p style="white-space: pre-line;">{{ $comment->body }}</p>
            @if ($comment->reply)
              <div class="meta">返信:</div>
              <p style="white-space: pre-line;">{{ $comment->reply }}</p>
            @endif
          </li>
        @endforeach
      </ul>
    @endif

    <h3>投稿する</h3>
    @if (session('comment_status'))
      <p role="status">{{ session('comment_status') }}</p>
    @endif
    @if ($errors->any())
      <ul role="alert">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    @endif

    <p class="meta">
      削除依頼などは投稿欄ではなく連絡フォームへ
      @if (! empty($contactFormUrl))
        （<a href="{{ $contactFormUrl }}">連絡フォーム</a>）
      @endif
    </p>

    <form method="POST" action="{{ route('comments.store', $article['slug']) }}">
      @csrf
      <div style="display:none;" aria-hidden="true">
        <label for="website">Website</label>
        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
      </div>

      <p>
        <label for="nickname">ニックネーム（任意・30字まで）</label><br>
        <input id="nickname" name="nickname" type="text" maxlength="30" value="{{ old('nickname') }}">
      </p>

      <p>
        <label for="body">本文（必須・1000字まで）</label><br>
        <textarea id="body" name="body" rows="5" maxlength="1000" required>{{ old('body') }}</textarea>
      </p>

      <p>
        <label>
          <input type="checkbox" name="credit_ok" value="1" @checked(old('credit_ok'))>
          訂正の記録にニックネームを載せてもよい
        </label>
      </p>

      <button type="submit">投稿する</button>
    </form>
  </section>
@endsection

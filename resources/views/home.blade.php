@extends('layouts.app', ['title' => 'ポケカ素人の勉強ノート'])

@section('content')
  <h1>ポケカ素人の勉強ノート</h1>
  <p>50代の初心者がポケカを学んだ記録を公開し、詳しい人のつっこみを受けて直すサイト。</p>
  <img src="/images/top-note.svg" alt="開いた勉強ノートと数枚のカードの図" width="600" height="260">

  <h2>新着記事</h2>
  @if ($articles === [])
    <p>公開中の記事なし。</p>
  @else
    <ul class="article-list">
      @foreach ($articles as $article)
        <li class="article-item">
          <a href="/articles/{{ $article['slug'] }}">{{ $article['title'] }}</a>
          <div class="meta">公開日: {{ $article['published_on'] }} / 柱: {{ $pillars[$article['pillar']] ?? $article['pillar'] }}</div>
        </li>
      @endforeach
    </ul>
  @endif

  <h2>最近の訂正</h2>
  @if (empty($recentCorrections) || $recentCorrections->isEmpty())
    <p>訂正の記録はまだありません。</p>
  @else
    <ul class="article-list">
      @foreach ($recentCorrections as $correction)
        <li class="article-item">
          <div class="meta">
            {{ optional($correction->corrected_on)->format('Y-m-d') }} /
            <a href="{{ route('articles.show', $correction->article_slug) }}">{{ $publishedBySlug[$correction->article_slug]['title'] ?? $correction->article_slug }}</a>
            @if ($correction->credit_name)
              / 情報提供: {{ $correction->credit_name }}
            @endif
          </div>
          <p style="white-space: pre-line;">{{ $correction->body }}</p>
        </li>
      @endforeach
    </ul>
  @endif
@endsection

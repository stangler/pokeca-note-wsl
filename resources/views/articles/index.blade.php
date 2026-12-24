@extends('layouts.app', ['title' => '記事一覧 - ポケカ素人の勉強ノート'])

@section('content')
  <h1>記事一覧</h1>

  <nav class="pillar-nav" aria-label="柱絞り込み">
    <a href="/articles">すべて</a>
    @foreach ($pillars as $id => $name)
      <a href="/articles?pillar={{ $id }}">{{ $id }}: {{ $name }}</a>
    @endforeach
  </nav>

  @if ($articles === [])
    <p>該当記事なし。</p>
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

  @if ($totalPages > 1)
    <nav class="pagination" aria-label="ページ送り">
      @if ($page > 1)
        <a href="/articles?{{ http_build_query(array_filter(['pillar' => $pillar, 'page' => $page - 1])) }}">前へ</a>
      @endif
      <span>{{ $page }} / {{ $totalPages }}</span>
      @if ($page < $totalPages)
        <a href="/articles?{{ http_build_query(array_filter(['pillar' => $pillar, 'page' => $page + 1])) }}">次へ</a>
      @endif
    </nav>
  @endif
@endsection

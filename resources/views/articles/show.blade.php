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
@endsection

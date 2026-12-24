@extends('layouts.app', ['title' => '用語集 - ポケカ素人の勉強ノート'])

@section('content')
  <h1>用語集</h1>

  @if ($terms === [])
    <p>登録済みの用語なし。</p>
  @else
    <ul class="article-list">
      @foreach ($terms as $term)
        <li id="{{ $term['title'] }}" class="article-item">
          <h2>{{ $term['title'] }}</h2>
          @if ($term['reading'] !== '')
            <div class="meta">読み: {{ $term['reading'] }}</div>
          @endif
          <div>{!! $term['html'] !!}</div>
          @if ($term['related'] !== [])
            <div class="meta">
              関連記事:
              @foreach ($term['related'] as $rel)
                <a href="/articles/{{ $rel['slug'] }}">{{ $rel['title'] }}</a>@if (! $loop->last), @endif
              @endforeach
            </div>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
@endsection

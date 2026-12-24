@extends('layouts.app', ['title' => '訂正の記録 - ポケカ素人の勉強ノート'])

@section('content')
  <h1>訂正の記録</h1>

  @if ($corrections->isEmpty())
    <p>訂正の記録はまだありません。</p>
  @else
    <ul class="article-list">
      @foreach ($corrections as $correction)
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

@extends('layouts.app', ['title' => '表示回数 - ポケカ素人の勉強ノート'])

@section('content')
  <h1>表示回数</h1>

  <p class="meta">
    <a href="{{ route('admin.comments.index') }}">投稿管理</a> /
    <a href="{{ route('admin.corrections.index') }}">訂正の記録管理</a> /
    <a href="{{ route('admin.export') }}">JSON控え保存</a>
  </p>

  <h2>記事別合計</h2>
  @if ($totals === [])
    <p>記録なし。</p>
  @else
    <ul>
      @foreach ($totals as $slug => $total)
        <li>{{ $slug }}: {{ $total }}回</li>
      @endforeach
    </ul>
  @endif

  <h2>日別内訳</h2>
  @if ($rows->isEmpty())
    <p>記録なし。</p>
  @else
    <ul>
      @foreach ($rows as $row)
        <li>{{ optional($row->viewed_on)->format('Y-m-d') }} / {{ $row->article_slug }}: {{ $row->count }}回</li>
      @endforeach
    </ul>
  @endif
@endsection

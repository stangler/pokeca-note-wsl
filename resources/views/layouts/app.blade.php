<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title ?? 'ポケカ素人の勉強ノート' }}</title>
  <style>
    body { font-family: sans-serif; line-height: 1.7; max-width: 820px; margin: 2rem auto; padding: 0 1rem; color: #222; }
    header, footer { border-bottom: 1px solid #ddd; padding-bottom: .75rem; margin-bottom: 1.5rem; }
    footer { border-top: 1px solid #ddd; border-bottom: 0; padding-top: 1rem; margin-top: 2.5rem; font-size: .9rem; color: #555; }
    nav a { margin-right: 1rem; }
    .meta { color: #555; font-size: .9rem; }
    .article-list { list-style: none; padding: 0; }
    .article-item { margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px solid #eee; }
  </style>
</head>
<body>
  <header>
    <nav aria-label="メインナビゲーション">
      <a href="{{ route('home') }}">トップ</a>
      <a href="{{ route('articles.index') }}">記事一覧</a>
      <a href="{{ route('glossary.index') }}">用語集</a>
      <a href="{{ route('corrections.index') }}">訂正の記録</a>
      <a href="{{ route('about') }}">このサイトについて</a>
      <a href="{{ route('privacy') }}">プライバシーポリシー</a>
    </nav>
  </header>

  <main>
    @yield('content')
  </main>

  <footer>
    <p>ポケカ素人の勉強ノート（50代初心者の学習記録）</p>
  </footer>
</body>
</html>

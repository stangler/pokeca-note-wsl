<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title ?? 'ポケカ素人の勉強ノート' }}</title>
  <link rel="stylesheet" href="/css/app.css">
</head>
<body>
  <header class="site-header">
    <div class="container site-header-inner">
      <p class="site-title"><a href="/">ポケカ素人の勉強ノート</a></p>
      <nav class="site-nav" aria-label="メインメニュー">
        <a href="/articles">記事</a>
        <a href="/glossary">用語集</a>
        <a href="/corrections">訂正の記録</a>
        <a href="/about">このサイトについて</a>
      </nav>
    </div>
  </header>

  <main class="container">
    @yield('content')
  </main>

  <footer class="site-footer">
    <div class="container site-footer-inner">
      <span>非公式のファンサイトです</span>
      <a href="/privacy">プライバシーポリシー</a>
    </div>
  </footer>
</body>
</html>

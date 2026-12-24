# ポケカ素人の勉強ノート

## 起動手順

~~~~bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
~~~~

## 記事の公開手順

1. `content/articles/` の下書き（`draft: true`）を編集し、本文（分からなかったこと / 調べたこと / 今の理解 / まだ分からないこと）と公式 `sources` を記入。
2. 確認日 `checked_on` と公開日 `published_on`（`YYYY-MM-DD`）を設定。
3. フロントマターを `draft: false` に変更。
4. `php artisan test` で全テスト成功を確認。
5. `.env` 除外を確認のうえ `main` へ commit & push（Railway 自動デプロイ）。

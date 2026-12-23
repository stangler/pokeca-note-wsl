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

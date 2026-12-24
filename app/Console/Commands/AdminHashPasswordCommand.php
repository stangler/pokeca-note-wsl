<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AdminHashPasswordCommand extends Command
{
    protected $signature = 'pokeca:admin-hash';

    protected $description = '非表示入力で管理者パスワードのハッシュを出力する';

    public function handle(): int
    {
        $password = $this->secret('管理者パスワード');
        if (! is_string($password) || $password === '') {
            $this->error('パスワードが空です。');

            return self::FAILURE;
        }

        $confirm = $this->secret('確認のため再入力');
        if ($password !== $confirm) {
            $this->error('パスワードが一致しません。');

            return self::FAILURE;
        }

        $this->line(password_hash($password, PASSWORD_DEFAULT));

        return self::SUCCESS;
    }
}

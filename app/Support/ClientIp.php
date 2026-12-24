<?php

namespace App\Support;

use Illuminate\Http\Request;

class ClientIp
{
    public static function resolve(Request $request): string
    {
        $realIp = trim((string) $request->headers->get('X-Real-IP', ''));
        if ($realIp !== '' && filter_var($realIp, FILTER_VALIDATE_IP) !== false) {
            return $realIp;
        }

        return (string) ($request->ip() ?? '');
    }
}

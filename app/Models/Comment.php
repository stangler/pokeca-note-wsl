<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'article_slug',
        'nickname',
        'body',
        'credit_ok',
        'status',
        'has_url',
        'reply',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'credit_ok' => 'boolean',
            'has_url' => 'boolean',
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(static function (Comment $comment): void {
            Correction::where('comment_id', $comment->id)->update([
                'comment_id' => null,
                'credit_name' => null,
            ]);
        });
    }
}

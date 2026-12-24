<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Correction extends Model
{
    protected $fillable = [
        'article_slug',
        'corrected_on',
        'body',
        'comment_id',
        'credit_name',
    ];

    protected function casts(): array
    {
        return [
            'corrected_on' => 'date',
        ];
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'article_slug',
        'viewed_on',
        'count',
    ];

    protected function casts(): array
    {
        return [
            'viewed_on' => 'date',
            'count' => 'integer',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WikiUserStat extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'months' => 'array',
            'hour_week' => 'array',
            'is_admin' => 'boolean',
            'top_contributor' => 'boolean',
        ];
    }
}

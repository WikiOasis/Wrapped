<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One user's precomputed stats on one wiki for one year.
 */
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

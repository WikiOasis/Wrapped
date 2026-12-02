<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Network-wide data for one user for one year (global groups, locks, blocks).
 */
class GlobalUserStat extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    /** @return string[] */
    public function groups(): array
    {
        return array_values(array_filter(explode(',', (string) $this->global_groups)));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

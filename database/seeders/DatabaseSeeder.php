<?php

namespace Database\Seeders;

use App\Models\GlobalUserStat;
use App\Models\WikiUserStat;
use App\Wrapped\DemoData;
use Illuminate\Database\Seeder;

/**
 * Loads the Figma mock-up user ("Zippybonzo") so the real /wrapped route can
 * be exercised locally without a MediaWiki export.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $year = config('wrapped.year');

        WikiUserStat::query()->where('year', $year)->where('user_name', DemoData::USER)->delete();
        GlobalUserStat::query()->where('year', $year)->where('user_name', DemoData::USER)->delete();

        foreach (DemoData::wikis($year) as $row) {
            WikiUserStat::create($row);
        }
        GlobalUserStat::create(DemoData::global($year));
    }
}

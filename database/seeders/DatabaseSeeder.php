<?php

namespace Database\Seeders;

use App\Models\GlobalUserStat;
use App\Models\WikiUserStat;
use App\Wrapped\DemoData;
use Illuminate\Database\Seeder;

/**
 * Loads the Figma mock-up user ("Zippybonzo") for the latest year and the two
 * before it, so the real /wrapped routes can be exercised locally without a
 * MediaWiki export.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $latest = (int) config('wrapped.year');

        // The latest year plus the two before it, so the lookback slide and
        // the past-years links have something to show.
        foreach ([$latest, $latest - 1, $latest - 2] as $year) {
            WikiUserStat::query()->where('year', $year)->where('user_name', DemoData::USER)->delete();
            foreach (DemoData::forYear($year, $latest) as $row) {
                WikiUserStat::create($row);
            }
        }

        GlobalUserStat::query()->where('year', $latest)->where('user_name', DemoData::USER)->delete();
        GlobalUserStat::create(DemoData::global($latest));
    }
}

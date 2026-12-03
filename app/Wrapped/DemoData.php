<?php

namespace App\Wrapped;

class DemoData
{
    public const USER = 'Zippybonzo';

    /**
     * The mock-up rows for $year, with earlier years scaled down so the
     * lookback slide has something to compare: last year is a bit over half
     * the size, the year before about a third. Older than that is empty.
     *
     * @return array<int,array>
     */
    public static function forYear(int $year, int $latest): array
    {
        return match ($latest - $year) {
            0 => self::wikis($year),
            1 => self::wikis($year, 0.58, 14),
            2 => self::wikis($year, 0.31, 8),
            default => [],
        };
    }

    /** @return array<int,array<int,array>> Earlier years for the lookback, keyed by year. */
    public static function past(int $year, int $latest, int $span = 2): array
    {
        $past = [];
        for ($y = $year - 1; $y >= $year - $span && $latest - $y <= 2; $y--) {
            $past[$y] = self::forYear($y, $latest);
        }

        return $past;
    }

    /** @return array<int,array> */
    public static function wikis(int $year, float $scale = 1.0, ?int $limit = null): array
    {
        $big = [
            ['Tidepool Quest Wiki', 'tidepoolwiki', 1206, true, true],
            ['Hollow Peaks Wiki', 'hollowpeakswiki', 744, true, false],
            ['Cinder Saga Wiki', 'cindersagawiki', 392, true, false],
            ['Starfall Atlas', 'starfallwiki', 238, true, false],
            ['Moth & Lantern Wiki', 'mothlanternwiki', 117, false, false],
        ];

        $rows = [];
        foreach ($big as $i => [$name, $db, $edits, $admin, $top]) {
            $edits = max(1, (int) round($edits * $scale));
            $rows[] = self::row($year, $db, $name, $edits, [
                'pages_created' => (int) round($edits * 0.039),
                'uploads' => (int) round($edits * 0.013),
                'file_edits' => (int) round($edits * 0.03),
                'reverts_made' => (int) round($edits * 0.022),
                'edits_reverted' => (int) round($edits * 0.06),
                'is_admin' => $admin,
                'top_contributor' => $i < 3,
                'patrols' => $admin ? [520, 310, 170, 92][$i] : 0,
                'blocks' => $admin ? [30, 18, 10, 5][$i] : 0,
                'deletes' => $admin ? [70, 41, 25, 12][$i] : 0,
                'protects' => $admin ? [22, 14, 7, 4][$i] : 0,
                'pages_started_5plus' => [14, 7, 4, 2, 0][$i],
                'files_used_3plus' => [5, 2, 1, 1, 0][$i],
                'biggest_edit_bytes' => $db === 'mothlanternwiki' ? 18400 : 4200 + $i * 800,
                'biggest_edit_page' => $db === 'mothlanternwiki' ? 'Lantern moth' : 'Main Page',
            ], $i);
        }

        // A long tail of 18 smaller wikis, 150 edits between them.
        $tail = [20, 18, 15, 13, 12, 11, 10, 9, 8, 7, 6, 5, 4, 4, 3, 2, 2, 1];
        foreach ($tail as $i => $edits) {
            $rows[] = self::row($year, "tailwiki$i", 'Little Wiki '.($i + 1), max(1, (int) round($edits * $scale)), [], $i + 5);
        }

        return $limit === null ? $rows : array_slice($rows, 0, $limit);
    }

    public static function global(int $year): array
    {
        return [
            'year' => $year,
            'central_id' => 1,
            'user_name' => self::USER,
            'global_groups' => 'global-sysop',
            'global_locks' => 38,
            'global_blocks' => 9,
        ];
    }

    private static function row(int $year, string $db, string $name, int $edits, array $extra, int $seed): array
    {
        mt_srand(crc32($db));

        // Spread edits over months with an October peak, matching the mock-up.
        $shape = [72, 98, 125, 85, 110, 134, 76, 93, 121, 190, 148, 114];
        $months = self::distribute($edits, $shape);

        // Mostly late at night, peaking at 11pm on Thursdays (UTC).
        $hourWeek = array_fill(0, 168, 0);
        $hourWeights = [6, 4, 3, 1, 1, 1, 1, 1, 1, 2, 2, 2, 3, 3, 3, 3, 3, 3, 4, 5, 6, 8, 12, 16];
        $dayWeights = [10, 11, 12, 16, 11, 9, 9];
        $weights = [];
        foreach ($dayWeights as $d => $dw) {
            foreach ($hourWeights as $h => $hw) {
                $weights[$d * 24 + $h] = $dw * $hw;
            }
        }
        foreach (self::distribute($edits, $weights) as $i => $count) {
            $hourWeek[$i] = $count;
        }

        // Active days: a 41-day streak from 12 Mar to 21 Apr on the home wiki,
        // scattered days elsewhere.
        $bits = array_fill(0, 46, 0);
        $active = $seed === 0 ? range(70, 110) : [];
        for ($d = 0; $d < 365; $d++) {
            if ($d !== 69 && $d !== 111 && mt_rand(0, 100) < min(15, $edits / 40)) {
                $active[] = $d;
            }
        }
        foreach ($active as $d) {
            $bits[intdiv($d, 8)] |= 1 << ($d % 8);
        }

        return array_merge([
            'year' => $year,
            'wiki' => $db,
            'wiki_name' => $name,
            'wiki_url' => "https://$db.wikioasis.org",
            'central_id' => 1,
            'user_name' => self::USER,
            'edits' => $edits,
            'pages_created' => 0,
            'uploads' => 0,
            'file_edits' => 0,
            'reverts_made' => 0,
            'edits_reverted' => 0,
            'bytes_added' => $edits * 220,
            'bytes_removed' => $edits * 40,
            'biggest_edit_bytes' => min(2000, $edits * 30),
            'biggest_edit_page' => 'Main Page',
            'biggest_edit_rev' => 1000 + $seed,
            'months' => $months,
            'hour_week' => $hourWeek,
            'active_days' => bin2hex(pack('C*', ...$bits)),
            'patrols' => 0,
            'blocks' => 0,
            'deletes' => 0,
            'protects' => 0,
            'is_admin' => false,
            'pages_started_5plus' => 0,
            'files_used_3plus' => 0,
            'top_contributor' => false,
            'tz_offset' => 0,
        ], $extra);
    }

    /** Split $total into integer buckets proportional to $weights. */
    private static function distribute(int $total, array $weights): array
    {
        $sum = array_sum($weights);
        $out = [];
        $given = 0;
        foreach ($weights as $k => $w) {
            $out[$k] = (int) floor($total * $w / $sum);
            $given += $out[$k];
        }
        arsort($weights);
        foreach (array_keys($weights) as $k) {
            if ($given >= $total) {
                break;
            }
            $out[$k]++;
            $given++;
        }
        ksort($out);

        return $out;
    }
}

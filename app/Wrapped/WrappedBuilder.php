<?php

namespace App\Wrapped;

use Carbon\CarbonImmutable;

/**
 * Turns a user's raw per-wiki rows into everything the story needs.
 *
 * This is deliberately pure (arrays in, array out) so it's easy to test and
 * so the demo mode can feed it a fixture without touching the database.
 * All the copy that depends on the numbers lives here too, so tweaking a
 * sentence doesn't mean hunting through Vue components.
 */
class WrappedBuilder
{
    private const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    private const DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    private const RHYTHMS = [
        'night' => ['title' => "You're a night owl.", 'short' => 'night owl', 'window' => 'landed after 10pm'],
        'early' => ['title' => "You're an early bird.", 'short' => 'early bird', 'window' => 'landed before 9am'],
        'day' => ['title' => "You're a nine-to-fiver.", 'short' => 'nine-to-fiver', 'window' => 'landed between 9am and 5pm'],
        'evening' => ['title' => "You're an evening regular.", 'short' => 'evening regular', 'window' => 'landed between 5pm and 10pm'],
    ];

    private const STYLES = [
        'tending' => [
            'persona' => 'Gardener',
            'label' => 'Tending',
            'desc' => 'fixing and improving pages',
            'blurb' => "You make what's already there better. No spotlight needed, the wiki just grows.",
            'color' => '#017a6d',
        ],
        'building' => [
            'persona' => 'Builder',
            'label' => 'Building',
            'desc' => 'new pages',
            'blurb' => "You start things. A blank page isn't scary to you, it's an invitation.",
            'color' => '#0fb5a2',
        ],
        'guarding' => [
            'persona' => 'Guardian',
            'label' => 'Guarding',
            'desc' => 'reverts and admin work',
            'blurb' => "You keep the place safe. When something breaks, you're already on it.",
            'color' => '#141c1b',
        ],
        'illustrating' => [
            'persona' => 'Illustrator',
            'label' => 'Illustrating',
            'desc' => 'adding images',
            'blurb' => 'You make wikis worth looking at. Pages with your pictures are pages people stay on.',
            'color' => '#bfd9d4',
        ],
    ];

    /** Dots that fit the "across the network" grid (14 x 8). */
    private const MAX_NETWORK_DOTS = 112;

    /** Dots in the streak grid (7 x 6). */
    private const STREAK_DOTS = 42;

    /**
     * @param  array<int,array>  $wikis  Rows shaped like wiki_user_stats (months/hour_week decoded)
     * @param  array|null  $global  Row shaped like global_user_stats, if any
     * @param  float  $percentile  Share (0-100) of other editors with fewer edits
     */
    public function build(
        string $userName,
        int $year,
        array $wikis,
        ?array $global = null,
        float $percentile = 0,
        ?CarbonImmutable $today = null,
    ): array {
        $today ??= CarbonImmutable::now('UTC');

        $wikis = array_values(array_filter($wikis, fn ($w) => $this->activity($w) > 0));
        usort($wikis, fn ($a, $b) => $b['edits'] <=> $a['edits'] ?: $this->activity($b) <=> $this->activity($a));

        $totals = $this->totals($wikis);

        if ($totals['edits'] === 0 && $totals['admin_actions'] === 0) {
            return ['empty' => true, 'year' => $year, 'user' => ['name' => $userName]];
        }

        $tzOffset = $wikis[0]['tz_offset'] ?? 0;
        $hourWeek = $this->shiftHourWeek($this->sumArrays($wikis, 'hour_week', 168), (int) $tzOffset);
        $months = $this->sumArrays($wikis, 'months', 12);

        $rhythm = $this->rhythm($hourWeek, $months, $totals['edits']);
        $style = $this->style($totals);
        $admin = $this->admin($wikis);
        $streak = $this->streak($wikis, $year);

        return [
            'empty' => false,
            'year' => $year,
            'user' => ['name' => $userName],
            'edits' => $this->edits($totals, $percentile, $year, $today),
            'rhythm' => $rhythm,
            'wikis' => $this->wikiRanking($wikis, $totals['edits']),
            'highlights' => $this->highlights($wikis, $streak),
            'admin' => $admin,
            'network' => $this->network($wikis, $global, $totals),
            'stuck' => $this->stuck($totals),
            'style' => $style,
            'share' => [
                'name' => $userName,
                'tagline' => implode(' · ', array_filter([
                    $style ? 'The '.$style['persona'] : null,
                    $rhythm['short'] ?? null,
                    $admin ? 'admin on '.$this->plural(count($admin['wikis']), 'wiki') : null,
                ])),
                'stats' => [
                    ['value' => number_format($totals['edits']), 'label' => 'edits'],
                    ['value' => number_format(count($wikis)), 'label' => count($wikis) === 1 ? 'wiki' : 'wikis'],
                    ['value' => number_format($totals['pages_created']), 'label' => 'pages created'],
                    ['value' => number_format($streak['days']), 'label' => 'day streak'],
                ],
            ],
        ];
    }

    private function totals(array $wikis): array
    {
        $keys = ['edits', 'pages_created', 'uploads', 'file_edits', 'reverts_made', 'edits_reverted',
            'bytes_added', 'patrols', 'blocks', 'deletes', 'protects', 'pages_started_5plus', 'files_used_3plus'];

        $totals = array_fill_keys($keys, 0);
        foreach ($wikis as $w) {
            foreach ($keys as $k) {
                $totals[$k] += (int) ($w[$k] ?? 0);
            }
        }
        $totals['admin_actions'] = $totals['patrols'] + $totals['blocks'] + $totals['deletes'] + $totals['protects'];
        $totals['top_contributor'] = count(array_filter($wikis, fn ($w) => ! empty($w['top_contributor'])));

        return $totals;
    }

    private function edits(array $t, float $percentile, int $year, CarbonImmutable $today): array
    {
        $yearStart = CarbonImmutable::create($year, 1, 1, 0, 0, 0, 'UTC');
        $daysInYear = $yearStart->daysInYear;
        $days = $today->year === $year ? max(1, $today->dayOfYear) : $daysInYear;
        $perDay = $t['edits'] / $days;

        if ($perDay >= 1) {
            $rounded = (int) round($perDay);
            $pace = sprintf("That's %s %s a day, every day.", $rounded > $perDay ? 'nearly' : 'over', number_format($rounded));
        } elseif ($perDay * 7 >= 1) {
            $pace = sprintf("That's about %s a week.", number_format(round($perDay * 7)));
        } else {
            $pace = 'Every single one of them counted.';
        }

        if ($percentile >= 50) {
            $pace .= sprintf(' More than %d%% of editors on WikiOasis.', floor($percentile));
        }

        return [
            'total' => $t['edits'],
            'blurb' => $pace,
            'chips' => array_values(array_filter([
                $t['pages_created'] ? $this->plural($t['pages_created'], 'new page') : null,
                $t['reverts_made'] ? $this->plural($t['reverts_made'], 'revert') : null,
                $t['uploads'] ? $this->plural($t['uploads'], 'upload') : null,
            ])),
        ];
    }

    private function rhythm(array $hourWeek, array $months, int $edits): ?array
    {
        if ($edits === 0) {
            return null;
        }

        $hours = array_fill(0, 24, 0);
        $days = array_fill(0, 7, 0);
        foreach ($hourWeek as $i => $count) {
            $hours[$i % 24] += $count;
            $days[intdiv($i, 24)] += $count;
        }

        $peakHour = array_search(max($hours), $hours, true);
        $peakDay = array_search(max($days), $days, true);
        $peakMonth = array_search(max($months), $months, true);

        $kind = match (true) {
            $peakHour >= 22 || $peakHour <= 4 => 'night',
            $peakHour <= 8 => 'early',
            $peakHour <= 16 => 'day',
            default => 'evening',
        };
        $windowHours = match ($kind) {
            'night' => [22, 23, 0, 1, 2, 3, 4],
            'early' => [5, 6, 7, 8],
            'day' => range(9, 16),
            'evening' => range(17, 21),
        };
        $inWindow = array_sum(array_intersect_key($hours, array_flip($windowHours)));
        $share = (int) round($inWindow / max(1, array_sum($hours)) * 100);

        $r = self::RHYTHMS[$kind];

        return [
            'kind' => $kind,
            'title' => $r['title'],
            'short' => $r['short'],
            'blurb' => sprintf(
                '%d%% of your edits %s. %s was your biggest month: %s.',
                $share,
                $r['window'],
                self::MONTHS[$peakMonth],
                $this->plural($months[$peakMonth], 'edit'),
            ),
            'months' => array_map(fn ($c, $i) => [
                'label' => self::MONTHS[$i][0],
                'name' => self::MONTHS[$i],
                'count' => $c,
            ], $months, array_keys($months)),
            'peakMonth' => $peakMonth,
            'peakHour' => $this->hourLabel($peakHour),
            'peakDay' => self::DAYS[$peakDay],
        ];
    }

    private function wikiRanking(array $wikis, int $totalEdits): array
    {
        $count = count($wikis);
        $top = $wikis[0];
        $topEdits = max(1, $top['edits']);

        $others = array_map(fn ($w) => [
            'name' => $w['wiki_name'],
            'url' => $w['wiki_url'] ?? null,
            'edits' => $w['edits'],
            'ratio' => round($w['edits'] / $topEdits, 4),
        ], array_slice($wikis, 1, 4));

        $rest = array_slice($wikis, 5);

        return [
            'count' => $count,
            'title' => $count === 1
                ? 'One wiki had your whole heart.'
                : sprintf('You edited %d wikis. One took the crown.', $count),
            'top' => [
                'name' => $top['wiki_name'],
                'url' => $top['wiki_url'] ?? null,
                'edits' => $top['edits'],
                'detail' => sprintf(
                    '%s · %d%% of your year',
                    $this->plural($top['edits'], 'edit'),
                    round($top['edits'] / max(1, $totalEdits) * 100),
                ),
            ],
            'others' => $others,
            'rest' => $rest ? sprintf(
                '+ %s · %s',
                $this->plural(count($rest), 'more wiki', 'more wikis'),
                $this->plural(array_sum(array_column($rest, 'edits')), 'edit'),
            ) : null,
        ];
    }

    private function highlights(array $wikis, array $streak): ?array
    {
        $biggest = null;
        foreach ($wikis as $w) {
            if (($w['biggest_edit_bytes'] ?? 0) > ($biggest['biggest_edit_bytes'] ?? 0)) {
                $biggest = $w;
            }
        }

        $hasStreak = $streak['days'] >= 2;
        $hasBiggest = $biggest && $biggest['biggest_edit_bytes'] >= 500 && $biggest['biggest_edit_page'];

        if (! $hasStreak && ! $hasBiggest) {
            return null;
        }

        $big = null;
        if ($hasBiggest) {
            $bytes = (int) $biggest['biggest_edit_bytes'];
            $words = $bytes / 6;
            $words = $words >= 1000 ? round($words / 500) * 500 : max(50, round($words / 50) * 50);
            $big = [
                'value' => '+'.$this->compact($bytes),
                'text' => sprintf(
                    'You edited "%s" on %s and added over %s bytes, that\'s around %s words.',
                    $biggest['biggest_edit_page'],
                    $biggest['wiki_name'],
                    number_format($this->floorSignificant($bytes, 2)),
                    number_format($words),
                ),
                'url' => ! empty($biggest['wiki_url']) && ! empty($biggest['biggest_edit_rev'])
                    ? rtrim($biggest['wiki_url'], '/').'/w/index.php?diff='.$biggest['biggest_edit_rev']
                    : null,
            ];
        }

        return [
            'title' => $hasStreak && $hasBiggest ? "Two moments you'll remember." : "A moment you'll remember.",
            'streak' => $hasStreak ? [
                'days' => $streak['days'],
                'range' => $streak['range'],
                'dots' => self::STREAK_DOTS,
                'filled' => min($streak['days'], self::STREAK_DOTS),
            ] : null,
            'biggest' => $big,
        ];
    }

    private function admin(array $wikis): ?array
    {
        $adminWikis = array_values(array_filter($wikis, fn ($w) => ! empty($w['is_admin'])));
        if (! $adminWikis) {
            return null;
        }

        $sum = fn ($key) => array_sum(array_column($adminWikis, $key));

        return [
            'title' => sprintf('You kept the lights on for %s.', $this->plural(count($adminWikis), 'wiki')),
            'stats' => [
                ['value' => number_format($sum('patrols')), 'label' => 'edits patrolled'],
                ['value' => number_format($sum('blocks')), 'label' => 'users blocked'],
                ['value' => number_format($sum('deletes')), 'label' => 'pages deleted'],
                ['value' => number_format($sum('protects')), 'label' => 'pages protected'],
            ],
            'wikis' => array_map(fn ($w) => $this->shortWikiName($w['wiki_name']), $adminWikis),
        ];
    }

    private function network(array $wikis, ?array $global, array $totals): ?array
    {
        $groups = array_filter(explode(',', (string) ($global['global_groups'] ?? '')));
        if (! $groups) {
            return null;
        }

        $count = count($wikis);

        return [
            'title' => sprintf('You helped %s.', $this->plural($count, 'wiki')),
            'dots' => array_map(fn ($w) => match (true) {
                $w['edits'] >= 10 => 3,
                $w['edits'] >= 2 => 2,
                default => 1,
            }, array_slice($wikis, 0, self::MAX_NETWORK_DOTS)),
            'stats' => [
                ['value' => number_format((int) ($global['global_locks'] ?? 0)), 'label' => 'global locks'],
                ['value' => number_format((int) ($global['global_blocks'] ?? 0)), 'label' => 'global blocks'],
                ['value' => number_format($totals['reverts_made']), 'label' => 'edits reverted'],
            ],
        ];
    }

    private function stuck(array $t): ?array
    {
        if ($t['edits'] === 0) {
            return null;
        }

        $pct = (int) floor(($t['edits'] - $t['edits_reverted']) / $t['edits'] * 100);

        $rows = array_values(array_filter([
            $t['pages_started_5plus'] ? [
                'value' => number_format($t['pages_started_5plus']),
                'label' => $t['pages_started_5plus'] === 1
                    ? 'page you started now has 5+ other editors'
                    : 'pages you started now have 5+ other editors',
            ] : null,
            $t['files_used_3plus'] ? [
                'value' => number_format($t['files_used_3plus']),
                'label' => $t['files_used_3plus'] === 1
                    ? 'image you uploaded is used on 3+ pages'
                    : 'images you uploaded are used on 3+ pages',
            ] : null,
            $t['top_contributor'] ? [
                'value' => number_format($t['top_contributor']),
                'label' => $t['top_contributor'] === 1
                    ? 'wiki where you are the top contributor'
                    : 'wikis where you are the top contributor',
            ] : null,
        ]));

        return [
            'percent' => $pct,
            'blurb' => 'of your edits are still there. '.match (true) {
                $pct >= 90 => 'Almost nobody reverted your edits.',
                $pct >= 75 => 'The vast majority held up.',
                default => 'Wikis are messy, and plenty of yours held on.',
            },
            'rows' => $rows,
        ];
    }

    private function style(array $t): ?array
    {
        $pageCreationsForUploads = min($t['uploads'], $t['pages_created']);
        $illustrating = max($t['uploads'], $t['file_edits']);
        $building = $t['pages_created'] - $pageCreationsForUploads;
        $guarding = $t['reverts_made'] + $t['admin_actions'];
        $tending = max(0, $t['edits'] - $building - $t['file_edits'] - $t['reverts_made']);

        $raw = compact('tending', 'building', 'guarding', 'illustrating');
        $sum = array_sum($raw);
        if ($sum === 0) {
            return null;
        }

        $percents = $this->percentages($raw);
        $leader = array_search(max($raw), $raw, true);
        $persona = self::STYLES[$leader];

        $mix = [];
        foreach ($raw as $key => $_) {
            $mix[] = [
                'key' => $key,
                'label' => self::STYLES[$key]['label'],
                'desc' => self::STYLES[$key]['desc'],
                'color' => self::STYLES[$key]['color'],
                'percent' => $percents[$key],
            ];
        }

        return [
            'persona' => $persona['persona'],
            'blurb' => $persona['blurb'],
            'mix' => $mix,
        ];
    }

    /**
     * Longest run of consecutive active days, across every wiki.
     *
     * @return array{days:int,range:?string}
     */
    private function streak(array $wikis, int $year): array
    {
        $bits = array_fill(0, 46, 0);
        foreach ($wikis as $w) {
            $bytes = array_values(unpack('C*', (string) hex2bin(str_pad((string) ($w['active_days'] ?? ''), 92, '0'))));
            foreach ($bytes as $i => $byte) {
                $bits[$i] |= $byte;
            }
        }

        $best = $run = 0;
        $bestEnd = null;
        for ($day = 0; $day < 366; $day++) {
            $active = ($bits[intdiv($day, 8)] >> ($day % 8)) & 1;
            $run = $active ? $run + 1 : 0;
            if ($run > $best) {
                $best = $run;
                $bestEnd = $day;
            }
        }

        if ($best === 0) {
            return ['days' => 0, 'range' => null];
        }

        $start = CarbonImmutable::create($year, 1, 1, 0, 0, 0, 'UTC');

        return [
            'days' => $best,
            'range' => sprintf(
                '%s to %s',
                $start->addDays($bestEnd - $best + 1)->format('j M'),
                $start->addDays($bestEnd)->format('j M'),
            ),
        ];
    }

    private function activity(array $w): int
    {
        return (int) ($w['edits'] ?? 0) + (int) ($w['uploads'] ?? 0) + (int) ($w['patrols'] ?? 0)
            + (int) ($w['blocks'] ?? 0) + (int) ($w['deletes'] ?? 0) + (int) ($w['protects'] ?? 0);
    }

    private function sumArrays(array $wikis, string $key, int $length): array
    {
        $sum = array_fill(0, $length, 0);
        foreach ($wikis as $w) {
            foreach (array_slice((array) ($w[$key] ?? []), 0, $length) as $i => $v) {
                $sum[$i] += (int) $v;
            }
        }

        return $sum;
    }

    /** Rotate the Mon-first, UTC 7x24 buckets into the user's timezone. */
    private function shiftHourWeek(array $hourWeek, int $offsetMinutes): array
    {
        $shift = (int) round($offsetMinutes / 60);
        if ($shift === 0) {
            return $hourWeek;
        }
        $shifted = array_fill(0, 168, 0);
        foreach ($hourWeek as $i => $count) {
            $shifted[(($i + $shift) % 168 + 168) % 168] = $count;
        }

        return $shifted;
    }

    /**
     * Whole-number percentages that always add up to 100 (largest remainder).
     *
     * @param  array<string,int>  $values
     * @return array<string,int>
     */
    private function percentages(array $values): array
    {
        $total = array_sum($values);
        $exact = array_map(fn ($v) => $v / $total * 100, $values);
        $floored = array_map('floor', $exact);
        $remaining = 100 - array_sum($floored);

        $remainders = array_map(fn ($e, $f) => $e - $f, $exact, $floored);
        $remainders = array_combine(array_keys($values), $remainders);
        arsort($remainders);
        foreach (array_slice(array_keys($remainders), 0, (int) $remaining) as $key) {
            $floored[$key]++;
        }

        return array_map('intval', $floored);
    }

    private function hourLabel(int $hour): string
    {
        return match (true) {
            $hour === 0 => '12am',
            $hour === 12 => '12pm',
            $hour < 12 => $hour.'am',
            default => ($hour - 12).'pm',
        };
    }

    private function compact(int $n): string
    {
        if ($n < 1000) {
            return (string) $n;
        }
        if ($n < 1_000_000) {
            return rtrim(rtrim(number_format($n / 1000, 1), '0'), '.').'k';
        }

        return rtrim(rtrim(number_format($n / 1_000_000, 1), '0'), '.').'M';
    }

    private function floorSignificant(int $n, int $digits): int
    {
        if ($n < 10 ** $digits) {
            return $n;
        }
        $factor = 10 ** ((int) floor(log10($n)) - $digits + 1);

        return (int) (floor($n / $factor) * $factor);
    }

    private function shortWikiName(string $name): string
    {
        return preg_replace('/\s+Wiki$/i', '', $name) ?: $name;
    }

    private function plural(int $n, string $singular, ?string $plural = null): string
    {
        return number_format($n).' '.($n === 1 ? $singular : ($plural ?? $singular.'s'));
    }
}

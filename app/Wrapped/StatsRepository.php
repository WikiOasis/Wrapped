<?php

namespace App\Wrapped;

use App\Models\GlobalUserStat;
use App\Models\WikiUserStat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class StatsRepository
{
    public function __construct(private WrappedBuilder $builder) {}

    public function wrappedFor(int $centralId, string $userName, int $year): array
    {
        return Cache::remember(
            "wrapped.$year.user.$centralId.".md5($userName),
            now()->addHours(6),
            function () use ($centralId, $userName, $year) {
                $wikis = $this->rowsFor($centralId, $userName)
                    ->where('year', $year)
                    ->get()
                    ->map(fn (WikiUserStat $row) => $row->toArray())
                    ->all();

                $global = GlobalUserStat::query()
                    ->where('year', $year)
                    ->where(fn (Builder $q) => $this->matchUser($q, $centralId, $userName))
                    ->first()
                    ?->toArray();

                $edits = array_sum(array_column($wikis, 'edits'));

                return $this->builder->build(
                    $userName,
                    $year,
                    $wikis,
                    $global,
                    $this->percentile($year, $edits),
                    past: $this->pastRows($centralId, $userName, $year),
                );
            }
        );
    }

    /**
     * Every year that has been imported, newest first.
     *
     * @return array<int,int>
     */
    public function availableYears(): array
    {
        return Cache::remember('wrapped.years', now()->addHours(6), fn () => WikiUserStat::query()
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->all());
    }

    /**
     * The years this person has a Wrapped for, newest first.
     *
     * @return array<int,int>
     */
    public function yearsFor(int $centralId, string $userName): array
    {
        return Cache::remember(
            "wrapped.years.user.$centralId.".md5($userName),
            now()->addHours(6),
            fn () => $this->rowsFor($centralId, $userName)
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year')
                ->map(fn ($y) => (int) $y)
                ->all(),
        );
    }

    /**
     * The person's rows for the lookback years, keyed by year. Only imported
     * years are included, so a year nobody exported never reads as a year
     * this person skipped.
     *
     * @return array<int,array<int,array>>
     */
    private function pastRows(int $centralId, string $userName, int $year): array
    {
        $span = max(0, (int) config('wrapped.lookback', 2));
        $years = array_values(array_filter(
            $this->availableYears(),
            fn ($y) => $y < $year && $y >= $year - $span,
        ));
        if (! $years) {
            return [];
        }

        $past = array_fill_keys($years, []);
        $this->rowsFor($centralId, $userName)
            ->whereIn('year', $years)
            ->get(['year', 'edits', 'pages_created', 'uploads', 'patrols', 'blocks', 'deletes', 'protects', 'active_days'])
            ->each(function (WikiUserStat $row) use (&$past) {
                $past[(int) $row->year][] = $row->toArray();
            });

        return $past;
    }

    private function rowsFor(int $centralId, string $userName): Builder
    {
        return WikiUserStat::query()->where(fn (Builder $q) => $this->matchUser($q, $centralId, $userName));
    }

    public function percentile(int $year, int $edits): float
    {
        if ($edits === 0) {
            return 0;
        }

        $totals = Cache::remember("wrapped.$year.totals", now()->addHours(6), fn () => WikiUserStat::query()
            ->where('year', $year)
            ->where('edits', '>', 0)
            ->groupBy('user_name')
            ->selectRaw('SUM(edits) AS total')
            ->orderBy('total')
            ->pluck('total')
            ->map(fn ($t) => (int) $t)
            ->all());

        $others = count($totals) - 1;
        if ($others <= 0) {
            return 0;
        }

        [$lo, $hi] = [0, count($totals)];
        while ($lo < $hi) {
            $mid = intdiv($lo + $hi, 2);
            $totals[$mid] < $edits ? $lo = $mid + 1 : $hi = $mid;
        }

        return $lo / $others * 100;
    }

    private function matchUser(Builder $q, int $centralId, string $userName): void
    {
        if ($centralId > 0) {
            $q->where('central_id', $centralId)
                ->orWhere(fn (Builder $q) => $q->where('central_id', 0)->where('user_name', $userName));
        } else {
            $q->where('user_name', $userName);
        }
    }
}

<?php

namespace App\Wrapped;

use App\Models\GlobalUserStat;
use App\Models\WikiUserStat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Reads the precomputed rows from the central Wrapped database.
 */
class StatsRepository
{
    public function __construct(private WrappedBuilder $builder) {}

    /**
     * Build (and cache) a user's Wrapped. Users are matched on their central
     * id first, falling back to the user name for unattached accounts.
     */
    public function wrappedFor(int $centralId, string $userName, int $year): array
    {
        return Cache::remember(
            "wrapped.$year.user.$centralId.".md5($userName),
            now()->addHours(6),
            function () use ($centralId, $userName, $year) {
                $wikis = WikiUserStat::query()
                    ->where('year', $year)
                    ->where(fn (Builder $q) => $this->matchUser($q, $centralId, $userName))
                    ->get()
                    ->map(fn (WikiUserStat $row) => $row->toArray())
                    ->all();

                $global = GlobalUserStat::query()
                    ->where('year', $year)
                    ->where(fn (Builder $q) => $this->matchUser($q, $centralId, $userName))
                    ->first()
                    ?->toArray();

                $edits = array_sum(array_column($wikis, 'edits'));

                return $this->builder->build($userName, $year, $wikis, $global, $this->percentile($year, $edits));
            }
        );
    }

    /**
     * Share (0-100) of other editors this year who made fewer edits.
     */
    public function percentile(int $year, int $edits): float
    {
        if ($edits === 0) {
            return 0;
        }

        // Sorted list of every editor's yearly total. Small enough to keep in
        // cache for a wiki farm of this size, and saves a GROUP BY per visit.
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

        // Binary search for how many totals are strictly below ours.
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

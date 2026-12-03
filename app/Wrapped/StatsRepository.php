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

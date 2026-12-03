<?php

namespace App\Http\Controllers;

use App\Wrapped\DemoData;
use App\Wrapped\StatsRepository;
use App\Wrapped\WrappedBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WrappedController extends Controller
{
    public function landing(): Response
    {
        return Inertia::render('Landing', [
            'year' => config('wrapped.year'),
            'demo' => config('wrapped.demo'),
        ]);
    }

    public function show(Request $request, StatsRepository $stats, ?int $year = null): Response|RedirectResponse
    {
        $user = $request->session()->get('wrapped_user');
        if (! $user) {
            return redirect()->route('home');
        }

        $latest = (int) config('wrapped.year');
        $year ??= $latest;
        abort_if($year > $latest || ($year !== $latest && ! in_array($year, $stats->availableYears(), true)), 404);

        return Inertia::render('Story', [
            'wrapped' => $stats->wrappedFor($user['id'], $user['name'], $year),
            'latest' => $year === $latest,
            'years' => $this->otherYears($stats->yearsFor($user['id'], $user['name']), $year, $latest, 'wrapped'),
        ]);
    }

    public function demo(Request $request, WrappedBuilder $builder, ?int $year = null): Response
    {
        abort_unless(config('wrapped.demo'), 404);

        $latest = (int) config('wrapped.year');
        $year ??= $latest;
        $wikis = DemoData::forYear($year, $latest);
        abort_if($year > $latest || ! $wikis, 404);

        $plain = $request->query('as') === 'editor';
        $strip = fn (array $rows) => array_map(fn ($w) => array_merge($w, [
            'is_admin' => false, 'patrols' => 0, 'blocks' => 0, 'deletes' => 0, 'protects' => 0,
        ]), $rows);

        $past = DemoData::past($year, $latest, (int) config('wrapped.lookback', 2));
        if ($plain) {
            $wikis = $strip($wikis);
            $past = array_map($strip, $past);
        }

        $years = array_values(array_filter(
            array_map(fn ($age) => $latest - $age, [0, 1, 2]),
            fn ($y) => DemoData::forYear($y, $latest) !== [],
        ));

        return Inertia::render('Story', [
            'wrapped' => $builder->build(
                DemoData::USER,
                $year,
                $wikis,
                $plain ? null : DemoData::global($year),
                96.4,
                past: $past,
            ),
            'demo' => true,
            'latest' => $year === $latest,
            'years' => $this->otherYears($years, $year, $latest, 'demo', $plain ? ['as' => 'editor'] : []),
        ]);
    }

    /**
     * Links to the person's other years, newest first. The latest year is
     * always offered when looking at an older one, even with no data in it,
     * so there is a way back.
     *
     * @param  array<int,int>  $years
     * @return array<int,array{year:int,href:string}>
     */
    private function otherYears(array $years, int $year, int $latest, string $route, array $query = []): array
    {
        $years = array_filter(array_unique([...$years, $latest]), fn ($y) => $y !== $year && $y <= $latest);
        rsort($years);

        return array_map(fn ($y) => [
            'year' => $y,
            'href' => route($route, [...($y === $latest ? [] : ['year' => $y]), ...$query], false),
        ], $years);
    }
}

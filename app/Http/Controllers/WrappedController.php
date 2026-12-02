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

    public function show(Request $request, StatsRepository $stats): Response|RedirectResponse
    {
        $user = $request->session()->get('wrapped_user');
        if (! $user) {
            return redirect()->route('home');
        }

        return Inertia::render('Story', [
            'wrapped' => $stats->wrappedFor($user['id'], $user['name'], config('wrapped.year')),
        ]);
    }

    public function demo(Request $request, WrappedBuilder $builder): Response
    {
        abort_unless(config('wrapped.demo'), 404);

        $year = config('wrapped.year');

        // ?as=editor hides the admin and global slides, to preview what
        // regular editors see.
        $plain = $request->query('as') === 'editor';
        $wikis = DemoData::wikis($year);
        if ($plain) {
            $wikis = array_map(fn ($w) => array_merge($w, [
                'is_admin' => false, 'patrols' => 0, 'blocks' => 0, 'deletes' => 0, 'protects' => 0,
            ]), $wikis);
        }

        return Inertia::render('Story', [
            'wrapped' => $builder->build(
                DemoData::USER,
                $year,
                $wikis,
                $plain ? null : DemoData::global($year),
                96.4,
            ),
            'demo' => true,
        ]);
    }
}

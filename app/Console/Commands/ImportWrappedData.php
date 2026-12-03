<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

#[Signature('wrapped:import {files* : One or more .sql exports (globs are fine)}')]
#[Description('Import WikiOasis Wrapped .sql exports into the central database')]
class ImportWrappedData extends Command
{
    public function handle(): int
    {
        $files = collect($this->argument('files'))
            ->flatMap(fn ($pattern) => glob($pattern) ?: [$pattern])
            ->unique()
            ->values();

        foreach ($files as $file) {
            if (! is_readable($file)) {
                $this->error("Can't read $file");

                return self::FAILURE;
            }

            DB::unprepared(file_get_contents($file));
            $this->line("Imported <info>$file</info>");
        }

        Cache::flush();
        $this->info(sprintf('Done: %d file(s). Cached results cleared.', $files->count()));

        return self::SUCCESS;
    }
}

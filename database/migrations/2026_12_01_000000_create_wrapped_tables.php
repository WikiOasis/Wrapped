<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Schema for the precomputed Wrapped data.
 *
 * These tables are filled by the .sql files that
 * mediawiki/maintenance/GenerateWrappedData.php produces, one file per wiki
 * (plus one --global file from the central wiki). Keep the column list in
 * sync with that script.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wiki_user_stats', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('wiki', 64);
            $table->string('wiki_name');
            $table->string('wiki_url')->nullable();
            $table->unsignedInteger('central_id')->default(0);
            $table->string('user_name');

            $table->unsignedInteger('edits')->default(0);
            $table->unsignedInteger('pages_created')->default(0);
            $table->unsignedInteger('uploads')->default(0);
            $table->unsignedInteger('file_edits')->default(0);
            $table->unsignedInteger('reverts_made')->default(0);
            $table->unsignedInteger('edits_reverted')->default(0);
            $table->unsignedBigInteger('bytes_added')->default(0);
            $table->unsignedBigInteger('bytes_removed')->default(0);

            $table->unsignedInteger('biggest_edit_bytes')->default(0);
            $table->string('biggest_edit_page')->nullable();
            $table->unsignedInteger('biggest_edit_rev')->nullable();

            // 12 monthly counts, and 7x24 (Mon-first, UTC) counts.
            $table->json('months');
            $table->json('hour_week');
            // 366-bit hex bitmap of days with any activity (bit n = day-of-year n, UTC).
            $table->char('active_days', 92);

            $table->unsignedInteger('patrols')->default(0);
            $table->unsignedInteger('blocks')->default(0);
            $table->unsignedInteger('deletes')->default(0);
            $table->unsignedInteger('protects')->default(0);
            $table->boolean('is_admin')->default(false);

            $table->unsignedInteger('pages_started_5plus')->default(0);
            $table->unsignedInteger('files_used_3plus')->default(0);
            $table->boolean('top_contributor')->default(false);
            // Minutes from UTC, from the user's timecorrection preference.
            $table->smallInteger('tz_offset')->nullable();

            $table->unique(['year', 'wiki', 'user_name']);
            $table->index(['year', 'central_id']);
            $table->index(['year', 'user_name']);
        });

        Schema::create('global_user_stats', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('central_id')->default(0);
            $table->string('user_name');
            $table->string('global_groups')->default('');
            $table->unsignedInteger('global_locks')->default(0);
            $table->unsignedInteger('global_blocks')->default(0);

            $table->index(['year', 'central_id']);
            $table->index(['year', 'user_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('global_user_stats');
        Schema::dropIfExists('wiki_user_stats');
    }
};

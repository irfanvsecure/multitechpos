<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the Arabic site (/ar/...) on deploy: runs `cms:ar-import`, which copies every English page and post
 * that has no Arabic version yet, using the translations in database/content-ar/tm. Arabic pages that already
 * exist are left alone. Safe to run again by hand: `php artisan cms:ar-import`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! \App\Models\Page::query()->exists()) {
            return; // content not imported on this server yet (fresh install): nothing to translate
        }

        try {
            Artisan::call('cms:ar-import');
            Log::info('Arabic content import: '.trim(Artisan::output()));
        } catch (\Throwable $e) {
            // never block the deploy; the import can be run again by hand
            Log::error('Arabic content import failed: '.$e->getMessage());
        }
    }

    public function down(): void
    {
        // Arabic pages are content: remove them through the MCP if ever needed.
    }
};

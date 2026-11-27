<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soft deletes: a deleted row stays for 30 days so it can be restored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weather_alert_sources', function (Blueprint $table): void {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('weather_alert_sources', function (Blueprint $table): void {
            $table->dropSoftDeletes();
        });
    }
};

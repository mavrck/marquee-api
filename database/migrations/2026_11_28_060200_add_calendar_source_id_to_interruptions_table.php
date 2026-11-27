<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which calendar source made an interruption. The foreign key is added separately.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->unsignedBigInteger('calendar_source_id')->nullable()->after('weather_alert_source_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->dropIndex(['calendar_source_id']);
            $table->dropColumn('calendar_source_id');
        });
    }
};

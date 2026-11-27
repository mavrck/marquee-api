<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which weather alert source made an interruption. The foreign key is added separately.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->unsignedBigInteger('weather_alert_source_id')->nullable()->after('user_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->dropIndex(['weather_alert_source_id']);
            $table->dropColumn('weather_alert_source_id');
        });
    }
};

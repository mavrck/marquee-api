<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weather_alert_sources', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('screen_weather_alert_source', function (Blueprint $table): void {
            $table->foreign('screen_id')->references('id')->on('screens')->cascadeOnDelete();
            $table->foreign('weather_alert_source_id')->references('id')->on('weather_alert_sources')->cascadeOnDelete();
        });

        // Deleting a source removes the interruptions it made.
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->foreign('weather_alert_source_id')->references('id')->on('weather_alert_sources')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->dropForeign(['weather_alert_source_id']);
        });

        Schema::table('screen_weather_alert_source', function (Blueprint $table): void {
            $table->dropForeign(['screen_id']);
            $table->dropForeign(['weather_alert_source_id']);
        });

        Schema::table('weather_alert_sources', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });
    }
};

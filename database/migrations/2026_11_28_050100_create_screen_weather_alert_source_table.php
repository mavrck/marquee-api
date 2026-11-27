<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The screens a weather alert source's interruptions show on, when not all of them.
 * Foreign keys are added separately.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screen_weather_alert_source', function (Blueprint $table): void {
            $table->unsignedBigInteger('screen_id');
            $table->unsignedBigInteger('weather_alert_source_id');
            $table->primary(['weather_alert_source_id', 'screen_id']);
            $table->index('screen_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screen_weather_alert_source');
    }
};

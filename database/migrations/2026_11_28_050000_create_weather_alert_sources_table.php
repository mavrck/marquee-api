<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Places whose National Weather Service alerts become interruptions. Foreign keys are
 * added separately.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weather_alert_sources', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('name');
            $table->string('location_name', 120);
            $table->decimal('latitude', 7, 4);
            $table->decimal('longitude', 7, 4);
            $table->string('alert_level', 16)->default('severe');
            $table->boolean('all_screens')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weather_alert_sources');
    }
};

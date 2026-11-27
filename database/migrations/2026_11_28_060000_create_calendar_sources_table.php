<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Calendars (ICS links) whose upcoming events become interruptions shortly before they
 * start. Foreign keys are added separately.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_sources', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('name');
            $table->string('ics_url', 2048);
            // For the start time in the message ("Starts at 3:00PM").
            $table->string('timezone');
            $table->unsignedSmallInteger('lead_minutes')->default(5);
            $table->string('level', 16)->default('info');
            $table->boolean('all_screens')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_sources');
    }
};

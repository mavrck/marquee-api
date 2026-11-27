<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_sources', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('calendar_source_screen', function (Blueprint $table): void {
            $table->foreign('calendar_source_id')->references('id')->on('calendar_sources')->cascadeOnDelete();
            $table->foreign('screen_id')->references('id')->on('screens')->cascadeOnDelete();
        });

        // Deleting a source removes the interruptions it made.
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->foreign('calendar_source_id')->references('id')->on('calendar_sources')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->dropForeign(['calendar_source_id']);
        });

        Schema::table('calendar_source_screen', function (Blueprint $table): void {
            $table->dropForeign(['calendar_source_id']);
            $table->dropForeign(['screen_id']);
        });

        Schema::table('calendar_sources', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });
    }
};

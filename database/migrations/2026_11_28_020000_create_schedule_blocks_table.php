<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_blocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('screen_id')->constrained()->cascadeOnDelete();
            // ISO days of the week the block starts on, 1 (Monday) to 7 (Sunday).
            $table->json('days');
            $table->time('starts_at');
            // Before starts_at means the block runs past midnight into the next day.
            $table->time('ends_at');
            // Null keeps the screen's own playlist or brightness.
            $table->foreignId('playlist_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('brightness')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_blocks');
    }
};

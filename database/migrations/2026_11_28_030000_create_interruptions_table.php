<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interruptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('screen_id')->constrained()->cascadeOnDelete();
            $table->string('source', 16);
            // The upstream ID (an alert or calendar event), so a refresh updates it in place.
            $table->string('external_id')->nullable();
            $table->string('title', 32);
            $table->string('message', 200)->nullable();
            $table->char('color', 7);
            $table->unsignedSmallInteger('duration_s');
            $table->unsignedInteger('repeat_every_s');
            $table->timestamp('starts_at');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(['screen_id', 'source', 'external_id']);
            $table->index(['screen_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interruptions');
    }
};

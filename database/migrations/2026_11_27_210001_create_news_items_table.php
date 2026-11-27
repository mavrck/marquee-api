<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('news_source_id')->constrained()->cascadeOnDelete();
            // A hash of the feed item's guid (or link, or title): how a story is recognised
            // from one fetch to the next.
            $table->char('guid', 40);
            // Already cleaned for the display: printable ASCII, at most 200 characters.
            $table->string('title', 200);
            $table->string('link', 2048)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamps();

            $table->unique(['news_source_id', 'guid']);
            $table->index(['news_source_id', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_items');
    }
};

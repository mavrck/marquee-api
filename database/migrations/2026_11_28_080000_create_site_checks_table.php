<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The latest check of each URL a website monitor slide lists, shared by every slide
 * that lists it. Written by `sites:check` every five minutes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_checks', function (Blueprint $table): void {
            $table->id();
            // URLs can be long; the hash is what's unique.
            $table->char('url_hash', 40)->unique();
            $table->string('url', 2048);
            $table->boolean('up');
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('response_ms')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_checks');
    }
};

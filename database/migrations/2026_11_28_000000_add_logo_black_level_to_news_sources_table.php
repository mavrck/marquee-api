<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news_sources', function (Blueprint $table): void {
            // Pixels no brighter than this (0–255, per channel) become pure black (LEDs off).
            $table->unsignedTinyInteger('logo_black_level')->default(0)->after('logo_source');
            $table->timestamp('logo_checked_at')->nullable()->after('logo_black_level');
        });
    }

    public function down(): void
    {
        Schema::table('news_sources', function (Blueprint $table): void {
            $table->dropColumn(['logo_black_level', 'logo_checked_at']);
        });
    }
};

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
            // Identifies the converted 40×40 bitmap served at /api/v1/assets/{hash}.
            $table->char('logo_hash', 16)->nullable()->after('logo_path');
            $table->index('logo_hash');
        });
    }

    public function down(): void
    {
        Schema::table('news_sources', function (Blueprint $table): void {
            $table->dropIndex(['logo_hash']);
            $table->dropColumn('logo_hash');
        });
    }
};

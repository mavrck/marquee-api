<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->dropForeign(['screen_id']);
        });
    }

    public function down(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->foreign('screen_id')->references('id')->on('screens')->cascadeOnDelete();
        });
    }
};

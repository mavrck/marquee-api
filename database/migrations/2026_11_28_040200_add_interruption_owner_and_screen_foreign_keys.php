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
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('interruption_screen', function (Blueprint $table): void {
            $table->foreign('interruption_id')->references('id')->on('interruptions')->cascadeOnDelete();
            $table->foreign('screen_id')->references('id')->on('screens')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('interruption_screen', function (Blueprint $table): void {
            $table->dropForeign(['interruption_id']);
            $table->dropForeign(['screen_id']);
        });

        Schema::table('interruptions', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });
    }
};

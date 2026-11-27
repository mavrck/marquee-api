<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Screens are linked through interruption_screen now, and the level sets the color.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->dropUnique(['screen_id', 'source', 'external_id']);
            $table->dropIndex(['screen_id', 'expires_at']);
            $table->dropColumn(['screen_id', 'color']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->unique(['user_id', 'source', 'external_id']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'source', 'external_id']);
            $table->dropIndex(['expires_at']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->unsignedBigInteger('screen_id')->nullable()->after('id');
            $table->char('color', 7)->default('#FFFFFF')->after('message');
            $table->index(['screen_id', 'expires_at']);
            $table->unique(['screen_id', 'source', 'external_id']);
        });
    }
};

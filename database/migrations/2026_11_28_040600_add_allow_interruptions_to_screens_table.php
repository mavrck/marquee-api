<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screens', function (Blueprint $table): void {
            $table->boolean('allow_interruptions')->default(true)->after('clock_24h');
        });
    }

    public function down(): void
    {
        Schema::table('screens', function (Blueprint $table): void {
            $table->dropColumn('allow_interruptions');
        });
    }
};

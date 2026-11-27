<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Interruptions get an owner, a level (info, warning, danger) and a choice of all the
 * owner's screens or only some. The owner's foreign key is added separately.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            // Nullable until existing rows are filled in; made required later.
            $table->unsignedBigInteger('user_id')->nullable()->after('id')->index();
            $table->boolean('all_screens')->default(false)->after('user_id');
            $table->string('level', 16)->default('info')->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('interruptions', function (Blueprint $table): void {
            $table->dropIndex(['user_id']);
            $table->dropColumn(['user_id', 'all_screens', 'level']);
        });
    }
};

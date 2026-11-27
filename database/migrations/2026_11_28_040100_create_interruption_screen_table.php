<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The screens an interruption shows on, when it isn't on all of them. Foreign keys are
 * added separately.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interruption_screen', function (Blueprint $table): void {
            $table->unsignedBigInteger('interruption_id');
            $table->unsignedBigInteger('screen_id');
            $table->primary(['interruption_id', 'screen_id']);
            $table->index('screen_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interruption_screen');
    }
};

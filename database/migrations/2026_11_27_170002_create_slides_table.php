<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slides', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('template');
            $table->unsignedSmallInteger('template_version');
            $table->json('settings');
            $table->timestamps();

            $table->index(['user_id', 'template']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slides');
    }
};

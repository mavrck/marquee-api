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
            // feed / site (found automatically), upload / url (chosen by the user, never
            // replaced automatically).
            $table->string('logo_source', 16)->nullable()->after('logo_hash');
        });
    }

    public function down(): void
    {
        Schema::table('news_sources', function (Blueprint $table): void {
            $table->dropColumn('logo_source');
        });
    }
};

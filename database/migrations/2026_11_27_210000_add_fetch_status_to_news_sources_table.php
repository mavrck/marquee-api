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
            // For conditional requests: unchanged feeds answer 304 and aren't re-read.
            $table->string('etag')->nullable()->after('accent_color');
            $table->string('last_modified')->nullable()->after('etag');
            $table->timestamp('last_fetched_at')->nullable()->after('last_modified');
            $table->timestamp('last_succeeded_at')->nullable()->after('last_fetched_at');
            $table->string('last_error', 500)->nullable()->after('last_succeeded_at');
            $table->unsignedInteger('failure_count')->default(0)->after('last_error');
        });
    }

    public function down(): void
    {
        Schema::table('news_sources', function (Blueprint $table): void {
            $table->dropColumn(['etag', 'last_modified', 'last_fetched_at', 'last_succeeded_at', 'last_error', 'failure_count']);
        });
    }
};

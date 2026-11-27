<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Devices no longer report a firmware version (the X-Matrix-Firmware header is gone).
        Schema::table('devices', function (Blueprint $table): void {
            $table->dropColumn('firmware_version');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->string('firmware_version')->nullable()->after('name');
        });
    }
};

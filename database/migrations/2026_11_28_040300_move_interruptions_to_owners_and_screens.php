<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Each existing interruption's screen becomes its one linked screen, and the screen's
 * owner its owner.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('interruptions')->whereNotNull('screen_id')->orderBy('id')->each(function (object $interruption): void {
            DB::table('interruption_screen')->insertOrIgnore(['interruption_id' => $interruption->id, 'screen_id' => $interruption->screen_id]);
            DB::table('interruptions')->where('id', $interruption->id)->update([
                'user_id' => DB::table('screens')->where('id', $interruption->screen_id)->value('user_id'),
            ]);
        });
    }

    public function down(): void
    {
        // Each interruption goes back to the first screen it's linked to.
        DB::table('interruption_screen')->orderBy('interruption_id')->each(function (object $link): void {
            DB::table('interruptions')->where('id', $link->interruption_id)->whereNull('screen_id')->update(['screen_id' => $link->screen_id]);
        });

        DB::table('interruption_screen')->delete();
    }
};

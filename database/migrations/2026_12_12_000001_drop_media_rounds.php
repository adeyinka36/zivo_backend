<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('media')) {
            return;
        }

        if (Schema::hasColumn('media', 'rounds') && Schema::hasColumn('media', 'audience_size')) {
            $perRound = 10;
            DB::table('media')
                ->whereNull('audience_size')
                ->update([
                    'audience_size' => DB::raw('CASE WHEN rounds > 0 THEN rounds * '.$perRound.' ELSE '.$perRound.' END'),
                ]);
        }

        $drop = array_values(array_filter(
            ['rounds_completed', 'rounds'],
            fn (string $column) => Schema::hasColumn('media', $column)
        ));

        if ($drop !== []) {
            Schema::table('media', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('media')) {
            return;
        }

        Schema::table('media', function (Blueprint $table) {
            if (! Schema::hasColumn('media', 'rounds')) {
                $table->unsignedInteger('rounds')->default(1);
            }
            if (! Schema::hasColumn('media', 'rounds_completed')) {
                $table->unsignedInteger('rounds_completed')->default(0);
            }
        });
    }
};

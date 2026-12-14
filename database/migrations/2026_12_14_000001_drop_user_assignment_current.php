<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_assignments') || ! Schema::hasColumn('user_assignments', 'current')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $indexNames = collect(DB::select('SHOW INDEX FROM user_assignments'))->pluck('Key_name');
            if ($indexNames->contains('user_assignments_one_current_per_user')) {
                DB::statement('DROP INDEX user_assignments_one_current_per_user ON user_assignments');
            }
        }

        if ($driver === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS user_assignments_one_current_per_user');
        }

        $dropCurrentIndex = Schema::hasIndex('user_assignments', 'user_assignments_user_id_current_index');

        Schema::table('user_assignments', function (Blueprint $table) use ($dropCurrentIndex) {
            if ($dropCurrentIndex) {
                $table->dropIndex('user_assignments_user_id_current_index');
            }
            $table->dropColumn('current');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('user_assignments') || Schema::hasColumn('user_assignments', 'current')) {
            return;
        }

        Schema::table('user_assignments', function (Blueprint $table) {
            $table->boolean('current')->default(false);
            $table->index(['user_id', 'current']);
        });
    }
};

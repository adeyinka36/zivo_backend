<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true) || ! Schema::hasTable('user_assignments')) {
            return;
        }

        if (Schema::hasColumn('user_assignments', 'current_owner')) {
            return;
        }

        DB::statement("ALTER TABLE user_assignments ADD COLUMN current_owner CHAR(36) GENERATED ALWAYS AS (IF(`current` = 1, `user_id`, NULL)) STORED");
        DB::statement('CREATE UNIQUE INDEX user_assignments_one_current_per_user ON user_assignments (current_owner)');
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true) || ! Schema::hasTable('user_assignments')) {
            return;
        }

        DB::statement('DROP INDEX user_assignments_one_current_per_user ON user_assignments');

        if (Schema::hasColumn('user_assignments', 'current_owner')) {
            Schema::table('user_assignments', function ($table) {
                $table->dropColumn('current_owner');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('media')) {
            Schema::table('media', function (Blueprint $table) {
                if (! Schema::hasColumn('media', 'audience_size')) {
                    $table->unsignedInteger('audience_size')->nullable()->after('rounds');
                }
                if (! Schema::hasColumn('media', 'audience_assigned_at')) {
                    $table->timestamp('audience_assigned_at')->nullable()->after('audience_size');
                }
            });
        }

        if (! Schema::hasTable('user_assignments')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        if (Schema::hasIndex('user_assignments', 'user_assignments_one_current_per_user')) {
            DB::statement('DROP INDEX user_assignments_one_current_per_user ON user_assignments');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('media')) {
            return;
        }

        Schema::table('media', function (Blueprint $table) {
            if (Schema::hasColumn('media', 'audience_assigned_at')) {
                $table->dropColumn('audience_assigned_at');
            }
            if (Schema::hasColumn('media', 'audience_size')) {
                $table->dropColumn('audience_size');
            }
        });
    }
};

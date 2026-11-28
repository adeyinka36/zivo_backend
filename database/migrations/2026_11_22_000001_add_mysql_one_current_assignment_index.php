<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_NAME = 'user_assignments_one_current_per_user';

    public function up(): void
    {
        if (! $this->isMysqlFamily() || ! Schema::hasTable('user_assignments')) {
            return;
        }

        $this->dropGeneratedCurrentOwnerColumn();
        $this->keepOneCurrentAssignmentPerUser();
        $this->addFunctionalUniqueIndex();
    }

    public function down(): void
    {
        if (! $this->isMysqlFamily() || ! Schema::hasTable('user_assignments')) {
            return;
        }

        if (Schema::hasIndex('user_assignments', self::INDEX_NAME)) {
            DB::statement('DROP INDEX '.self::INDEX_NAME.' ON user_assignments');
        }
    }

    private function isMysqlFamily(): bool
    {
        return in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function dropGeneratedCurrentOwnerColumn(): void
    {
        if (! Schema::hasColumn('user_assignments', 'current_owner')) {
            return;
        }

        if (Schema::hasIndex('user_assignments', self::INDEX_NAME)) {
            DB::statement('DROP INDEX '.self::INDEX_NAME.' ON user_assignments');
        }

        Schema::table('user_assignments', function ($table) {
            $table->dropColumn('current_owner');
        });
    }

    private function keepOneCurrentAssignmentPerUser(): void
    {
        $duplicateUserIds = DB::table('user_assignments')
            ->select('user_id')
            ->where('current', true)
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('user_id');

        foreach ($duplicateUserIds as $userId) {
            $keepId = DB::table('user_assignments')
                ->where('user_id', $userId)
                ->where('current', true)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->value('id');

            if (! is_string($keepId) || $keepId === '') {
                continue;
            }

            DB::table('user_assignments')
                ->where('user_id', $userId)
                ->where('current', true)
                ->where('id', '!=', $keepId)
                ->update([
                    'current' => false,
                    'updated_at' => Carbon::now(),
                ]);
        }
    }

    private function addFunctionalUniqueIndex(): void
    {
        if (Schema::hasIndex('user_assignments', self::INDEX_NAME)) {
            return;
        }

        DB::statement(
            'CREATE UNIQUE INDEX '.self::INDEX_NAME.' ON user_assignments ((IF(`current` = 1, `user_id`, NULL)))'
        );
    }
};

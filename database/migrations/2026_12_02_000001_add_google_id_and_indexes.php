<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'google_id')) {
                $table->string('google_id')->nullable()->unique();
            }
        });

        $this->addIndex('claims', 'claimant_id');
        $this->addIndex('item_reports', 'reporter_id');
        $this->addIndex('comments', 'user_id');
    }

    public function down(): void
    {
        $this->dropIndex('comments', 'user_id');
        $this->dropIndex('item_reports', 'reporter_id');
        $this->dropIndex('claims', 'claimant_id');

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'google_id')) {
                $table->dropUnique(['google_id']);
                $table->dropColumn('google_id');
            }
        });
    }

    private function addIndex(string $table, string $column): void
    {
        if (! Schema::hasIndex($table, [$column])) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($column));
        }
    }

    private function dropIndex(string $table, string $column): void
    {
        // InnoDB needs the index for the foreign key, even after rollback.
        if (Schema::getConnection() instanceof MySqlConnection && Schema::hasForeignKey($table, [$column])) {
            return;
        }

        if (Schema::hasIndex($table, "{$table}_{$column}_index")) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex([$column]));
        }
    }
};

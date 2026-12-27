<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables participating in PPKS Medan vs Puslit Marihat branch separation.
     *
     * @var list<string>
     */
    private array $tables = [
        'users',
        'members',
        'catalogs',
        'collections',
        'collectionloans',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'branch_code')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('branch_code', 32)->default('medan')->index();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'branch_code')) {
                continue;
            }

            if (Schema::hasIndex($tableName, ['branch_code'])) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropIndex(['branch_code']);
                });
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('branch_code');
            });
        }
    }
};

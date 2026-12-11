<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $indexes = [
            'catalogs' => ['Title', 'Author', 'IsOPAC'],
            'collections' => ['Status_id', 'QuarantinedAt', 'NomorBarcode', 'Title'],
            'collectionloanitems' => ['LoanStatus', 'DueDate', 'LoanDate'],
            'members' => ['StatusAnggota_id', 'Fullname'],
            'memberguesses' => ['VisitedAt'],
        ];

        foreach ($indexes as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }
                try {
                    Schema::table($table, function (Blueprint $blueprint) use ($column) {
                        $blueprint->index($column);
                    });
                } catch (Throwable) {
                    // Index already exists on this column.
                }
            }
        }
    }

    public function down(): void
    {
        // Indexes are non-destructive performance optimizations.
    }
};

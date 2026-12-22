<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('collections')) {
            Schema::table('collections', function (Blueprint $table) {
                if (Schema::hasColumn('collections', 'QuarantinedAt') && Schema::hasColumn('collections', 'Status_id') && Schema::hasColumn('collections', 'IsOPAC')) {
                    $table->index(['QuarantinedAt', 'Status_id', 'IsOPAC'], 'idx_collections_quarantine_status_opac');
                }
            });
        }

        if (Schema::hasTable('catalogs')) {
            Schema::table('catalogs', function (Blueprint $table) {
                if (Schema::hasColumn('catalogs', 'Worksheet_id') && Schema::hasColumn('catalogs', 'WorkflowStatus') && Schema::hasColumn('catalogs', 'IsOPAC')) {
                    $table->index(['Worksheet_id', 'WorkflowStatus', 'IsOPAC'], 'idx_catalogs_worksheet_status_opac');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('collections')) {
            Schema::table('collections', function (Blueprint $table) {
                $table->dropIndex('idx_collections_quarantine_status_opac');
            });
        }

        if (Schema::hasTable('catalogs')) {
            Schema::table('catalogs', function (Blueprint $table) {
                $table->dropIndex('idx_catalogs_worksheet_status_opac');
            });
        }
    }
};

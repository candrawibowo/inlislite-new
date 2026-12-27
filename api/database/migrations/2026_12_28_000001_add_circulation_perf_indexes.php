<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('collectionloanitems')) {
            Schema::table('collectionloanitems', function (Blueprint $table) {
                if (! Schema::hasIndex('collectionloanitems', 'idx_loanitems_col_status_id')) {
                    $table->index(['Collection_id', 'LoanStatus', 'ID'], 'idx_loanitems_col_status_id');
                }
                if (! Schema::hasIndex('collectionloanitems', 'idx_loanitems_status_due')) {
                    $table->index(['LoanStatus', 'DueDate'], 'idx_loanitems_status_due');
                }
            });
        }

        if (Schema::hasTable('collection_bookings')) {
            Schema::table('collection_bookings', function (Blueprint $table) {
                if (! Schema::hasIndex('collection_bookings', 'idx_bookings_member_col_status')) {
                    $table->index(['Member_id', 'Collection_id', 'Status'], 'idx_bookings_member_col_status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('collectionloanitems')) {
            Schema::table('collectionloanitems', function (Blueprint $table) {
                if (Schema::hasIndex('collectionloanitems', 'idx_loanitems_col_status_id')) {
                    $table->dropIndex('idx_loanitems_col_status_id');
                }
                if (Schema::hasIndex('collectionloanitems', 'idx_loanitems_status_due')) {
                    $table->dropIndex('idx_loanitems_status_due');
                }
            });
        }

        if (Schema::hasTable('collection_bookings')) {
            Schema::table('collection_bookings', function (Blueprint $table) {
                if (Schema::hasIndex('collection_bookings', 'idx_bookings_member_col_status')) {
                    $table->dropIndex('idx_bookings_member_col_status');
                }
            });
        }
    }
};

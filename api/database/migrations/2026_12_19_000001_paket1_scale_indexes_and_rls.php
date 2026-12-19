<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $indexes = [
            ['catalogs', 'idx_catalogs_isopac_id', ['IsOPAC', 'ID']],
            ['catalogs', 'idx_catalogs_publisher', ['Publisher']],
            ['catalogs', 'idx_catalogs_publish_loc', ['PublishLocation']],
            ['catalogs', 'idx_catalogs_publish_year', ['PublishYear']],
            ['catalogs', 'idx_catalogs_subject', ['Subject']],
            ['catalogs', 'idx_catalogs_create_date', ['CreateDate']],
            ['collections', 'idx_collections_catalog_id', ['Catalog_id']],
            ['collections', 'idx_collections_create_date', ['CreateDate']],
            ['catalogfiles', 'idx_catalogfiles_cat_pub', ['Catalog_id', 'IsPublish']],
            ['catalogfiles', 'idx_catalogfiles_pub_type', ['IsPublish', 'FileType']],
            ['catalogfiles', 'idx_catalogfiles_create_date', ['CreateDate']],
            ['catalog_articles', 'idx_articles_author', ['Author']],
            ['catalog_articles', 'idx_articles_subject', ['Subject']],
            ['catalog_articles', 'idx_articles_year', ['PublishYear']],
            ['members', 'idx_members_register_date', ['RegisterDate']],
            ['members', 'idx_members_deleted_at', ['deleted_at']],
            ['collectionloanitems', 'idx_loan_items_actual_return', ['ActualReturn']],
            ['collectionloanitems', 'idx_loan_items_loan_date', ['LoanDate']],
            ['member_guests', 'idx_member_guests_visited_at', ['VisitedAt']],
            ['bacaditempat', 'idx_bacaditempat_read_at', ['ReadAt']],
            ['acquisition_proposals', 'idx_acq_proposals_status', ['Status']],
            ['audit_logs', 'idx_audit_logs_resource', ['resource', 'resource_id']],
            ['audit_logs', 'idx_audit_logs_created_at', ['created_at']],
            ['search_histories', 'idx_search_histories_searched_at', ['SearchedAt']],
        ];

        $isPgsql = DB::getDriverName() === 'pgsql';

        foreach ($indexes as [$table, $name, $cols]) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $allColsExist = true;
            foreach ($cols as $c) {
                if (! Schema::hasColumn($table, $c)) {
                    $allColsExist = false;
                    break;
                }
            }
            if (! $allColsExist) {
                continue;
            }

            $quotedCols = implode(', ', array_map(fn ($c) => "\"{$c}\"", $cols));
            $tableRef = $isPgsql ? "public.\"{$table}\"" : "\"{$table}\"";
            DB::statement("CREATE INDEX IF NOT EXISTS \"{$name}\" ON {$tableRef} ({$quotedCols})");
        }

        if ($isPgsql) {
            $rlsTables = [
                'users',
                'personal_access_tokens',
                'password_reset_tokens',
                'sessions',
                'members',
                'catalogs',
                'collections',
                'catalogfiles',
                'catalog_articles',
                'collectionloans',
                'collectionloanitems',
                'pelanggaran',
                'bacaditempat',
                'member_guests',
                'group_guests',
                'member_donations',
                'collection_bookings',
                'audit_logs',
                'app_settings',
                'sms_logs',
                'loker_transaksi',
                'search_histories',
                'master_references',
            ];

            foreach ($rlsTables as $table) {
                if (Schema::hasTable($table)) {
                    DB::statement("ALTER TABLE public.\"{$table}\" ENABLE ROW LEVEL SECURITY");
                }
            }
        }
    }

    public function down(): void
    {
        // Additive performance indexes and security RLS are kept on rollback.
    }
};

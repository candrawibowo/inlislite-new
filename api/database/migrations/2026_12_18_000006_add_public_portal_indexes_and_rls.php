<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $statements = [
            'ALTER TABLE public.member_favorites ENABLE ROW LEVEL SECURITY',
            'ALTER TABLE public.acquisition_proposals ENABLE ROW LEVEL SECURITY',
            'CREATE INDEX IF NOT EXISTS idx_members_member_no ON public.members ("MemberNo")',
            'CREATE INDEX IF NOT EXISTS idx_members_identity_no ON public.members ("IdentityNo")',
            'CREATE INDEX IF NOT EXISTS idx_members_email_lower ON public.members (LOWER("Email"))',
            'CREATE INDEX IF NOT EXISTS idx_bacaditempat_read_loc ON public.bacaditempat ("ReadAt", "LocationLibraryName", "LocationName")',
            'CREATE INDEX IF NOT EXISTS idx_bacaditempat_member ON public.bacaditempat ("Member_id", "ID" DESC)',
            'CREATE INDEX IF NOT EXISTS idx_member_guests_visit_loc ON public.member_guests ("VisitedAt", "Location", "VisitorType")',
            'CREATE INDEX IF NOT EXISTS idx_member_guests_member_no ON public.member_guests ("MemberNo", "ID" DESC)',
            'CREATE INDEX IF NOT EXISTS idx_group_guests_visit_loc ON public.group_guests ("VisitedAt", "Location")',
            'CREATE INDEX IF NOT EXISTS idx_loan_items_member_return ON public.collectionloanitems ("member_id", "ActualReturn", "LoanStatus")',
            'CREATE INDEX IF NOT EXISTS idx_pelanggaran_member ON public.pelanggaran ("Member_id", "ID" DESC)',
            'CREATE INDEX IF NOT EXISTS idx_collection_bookings_member ON public.collection_bookings ("Member_id", "Status")',
            'CREATE INDEX IF NOT EXISTS idx_member_donations_member_no ON public.member_donations ("MemberNo", "ID" DESC)',
        ];

        foreach ($statements as $sql) {
            DB::statement($sql);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $statements = [
            'DROP INDEX IF EXISTS idx_member_donations_member_no',
            'DROP INDEX IF EXISTS idx_collection_bookings_member',
            'DROP INDEX IF EXISTS idx_pelanggaran_member',
            'DROP INDEX IF EXISTS idx_loan_items_member_return',
            'DROP INDEX IF EXISTS idx_group_guests_visit_loc',
            'DROP INDEX IF EXISTS idx_member_guests_member_no',
            'DROP INDEX IF EXISTS idx_member_guests_visit_loc',
            'DROP INDEX IF EXISTS idx_bacaditempat_member',
            'DROP INDEX IF EXISTS idx_bacaditempat_read_loc',
            'DROP INDEX IF EXISTS idx_members_email_lower',
            'DROP INDEX IF EXISTS idx_members_identity_no',
            'DROP INDEX IF EXISTS idx_members_member_no',
        ];

        foreach ($statements as $sql) {
            DB::statement($sql);
        }
    }
};

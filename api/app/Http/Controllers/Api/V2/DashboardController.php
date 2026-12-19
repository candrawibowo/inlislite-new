<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\AcquisitionProposal;
use App\Models\Catalog;
use App\Models\Collection;
use App\Models\CollectionBooking;
use App\Models\CollectionLoanItem;
use App\Models\CollectionTransfer;
use App\Models\DepositTransaction;
use App\Models\Locker;
use App\Models\Member;
use App\Models\MemberGuest;
use App\Models\Pelanggaran;
use App\Models\ReadOnLocation;
use App\Models\SurveyResponse;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $payload = Cache::remember('dashboard_summary_v2', 20, fn () => $this->buildSummaryPayload());

        return ApiResponse::success($payload);
    }

    private function buildSummaryPayload(): array
    {
        $today = Carbon::today();
        $sixMonthsStart = $today->copy()->startOfMonth()->subMonths(5);
        $sixMonthsEnd = $today->copy()->endOfMonth();

        $memberStats = Member::selectRaw('COUNT(*) as total, SUM(CASE WHEN "StatusAnggota_id" = ? THEN 1 ELSE 0 END) as active', [Member::STATUS_ACTIVE])->first();
        $totalMembers = (int) ($memberStats->total ?? 0);
        $activeMembers = (int) ($memberStats->active ?? 0);

        $collectionStats = Collection::selectRaw('COUNT(*) as total, SUM(CASE WHEN "Status_id" = ? THEN 1 ELSE 0 END) as available', [Collection::STATUS_AVAILABLE])->first();
        $totalCollections = (int) ($collectionStats->total ?? 0);
        $availableCollections = (int) ($collectionStats->available ?? 0);

        $loanStats = CollectionLoanItem::selectRaw(
            'SUM(CASE WHEN "LoanStatus" = ? THEN 1 ELSE 0 END) as active, SUM(CASE WHEN "LoanStatus" = ? AND "DueDate" < ? THEN 1 ELSE 0 END) as overdue',
            ['Loan', 'Loan', $today->format('Y-m-d')]
        )->first();
        $activeLoans = (int) ($loanStats->active ?? 0);
        $overdueLoans = (int) ($loanStats->overdue ?? 0);
        $totalFines = (float) Pelanggaran::sum('JumlahDenda');

        $pendingBookings = CollectionBooking::where('Status', 'PENDING')->count();
        $pendingProposals = AcquisitionProposal::where('Status', 'PENDING')->count();
        $inTransitTransfers = CollectionTransfer::where('Status', 'IN_TRANSIT')->count();
        $activeReadOnLocation = ReadOnLocation::whereNull('ReturnedAt')->count();
        $totalGuests = MemberGuest::count();
        $lockerStats = Locker::selectRaw('COUNT(*) as total, SUM(CASE WHEN "Status" = ? THEN 1 ELSE 0 END) as occupied', ['OCCUPIED'])->first();
        $totalLockers = (int) ($lockerStats->total ?? 0);
        $occupiedLockers = (int) ($lockerStats->occupied ?? 0);
        $totalDeposits = DepositTransaction::count();
        $surveyStats = SurveyResponse::selectRaw('COUNT(*) as total, AVG("Rating") as avg_rating')->first();
        $avgSurveyRating = round((float) ($surveyStats->avg_rating ?? 0), 2);
        $surveyCount = (int) ($surveyStats->total ?? 0);

        // 6-month Circulation & Visitor Trend (Monthly) - 3 grouped SQL queries
        $isPgsql = DB::getDriverName() === 'pgsql';
        $ymLoanExpr = $isPgsql ? "to_char(\"LoanDate\", 'YYYY-MM')" : "strftime('%Y-%m', LoanDate)";
        $ymReturnExpr = $isPgsql ? "to_char(\"ActualReturn\", 'YYYY-MM')" : "strftime('%Y-%m', ActualReturn)";
        $ymGuestExpr = $isPgsql ? "to_char(\"VisitedAt\", 'YYYY-MM')" : "strftime('%Y-%m', VisitedAt)";

        $loanMonths = DB::table('collectionloanitems')
            ->whereBetween('LoanDate', [$sixMonthsStart, $sixMonthsEnd])
            ->selectRaw("{$ymLoanExpr} as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $returnMonths = DB::table('collectionloanitems')
            ->whereBetween('ActualReturn', [$sixMonthsStart, $sixMonthsEnd])
            ->selectRaw("{$ymReturnExpr} as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $guestMonths = DB::table('member_guests')
            ->whereBetween('VisitedAt', [$sixMonthsStart, $sixMonthsEnd])
            ->selectRaw("{$ymGuestExpr} as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $today->copy()->startOfMonth()->subMonths($i);
            $key = $month->format('Y-m');
            $trend[] = [
                'date' => $key,
                'label' => $month->format('M Y'),
                'loans' => (int) ($loanMonths[$key] ?? 0),
                'returns' => (int) ($returnMonths[$key] ?? 0),
                'guests' => (int) ($guestMonths[$key] ?? 0),
            ];
        }

        // Catalog MARC Pipeline Breakdown - 1 groupBy query instead of 4
        $pipelineCounts = Catalog::select('WorkflowStatus', DB::raw('COUNT(*) as total'))
            ->groupBy('WorkflowStatus')
            ->pluck('total', 'WorkflowStatus');
        $catalogPipeline = [
            'siap_layan' => (int) ($pipelineCounts[Catalog::STATUS_READY] ?? 0),
            'katalogisasi' => (int) ($pipelineCounts[Catalog::STATUS_CATALOGING] ?? 0),
            'akuisisi_draft' => (int) ($pipelineCounts[Catalog::STATUS_DRAFT] ?? 0),
            'karantina' => (int) ($pipelineCounts[Catalog::STATUS_QUARANTINE] ?? 0),
        ];

        // Top 5 Catalog Subjects
        $topSubjects = Catalog::select('Subject', DB::raw('COUNT(*) as total'))
            ->whereNotNull('Subject')
            ->where('Subject', '!=', '')
            ->groupBy('Subject')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'subject' => $row->Subject,
                'total' => (int) $row->total,
            ])
            ->values();

        // Actionable Alerts (Overdue Loans)
        $overdueList = CollectionLoanItem::with(['member:ID,MemberNo,Fullname', 'collection:ID,NomorBarcode,Title'])
            ->where('LoanStatus', 'Loan')
            ->where('DueDate', '<', $today)
            ->orderBy('DueDate')
            ->limit(5)
            ->get()
            ->map(fn (CollectionLoanItem $item) => [
                'loan_id' => $item->CollectionLoan_id,
                'member_no' => $item->member?->MemberNo,
                'member_name' => $item->member?->Fullname,
                'barcode' => $item->collection?->NomorBarcode,
                'title' => $item->collection?->Title,
                'due_date' => $item->DueDate?->format('Y-m-d'),
                'late_days' => $item->DueDate ? (int) Carbon::parse($item->DueDate)->startOfDay()->diffInDays($today) : 0,
            ]);

        $recentTransactions = CollectionLoanItem::with(['member:ID,MemberNo,Fullname', 'collection:ID,NomorBarcode,Title'])
            ->latest('ID')
            ->limit(8)
            ->get()
            ->map(fn (CollectionLoanItem $item) => [
                'id' => $item->ID,
                'loan_id' => $item->CollectionLoan_id,
                'member_no' => $item->member?->MemberNo,
                'member_name' => $item->member?->Fullname,
                'barcode' => $item->collection?->NomorBarcode,
                'title' => $item->collection?->Title,
                'status' => $item->LoanStatus,
                'loan_date' => $item->LoanDate?->format('Y-m-d'),
                'due_date' => $item->DueDate?->format('Y-m-d'),
                'actual_return' => $item->ActualReturn?->format('Y-m-d'),
            ]);

        return [
            'metrics' => [
                'total_catalogs' => (int) $pipelineCounts->sum(),
                'total_members' => $totalMembers,
                'active_members' => $activeMembers,
                'total_collections' => $totalCollections,
                'available_collections' => $availableCollections,
                'active_loans' => $activeLoans,
                'overdue_loans' => $overdueLoans,
                'total_fines' => $totalFines,
                'pending_bookings' => $pendingBookings,
                'pending_proposals' => $pendingProposals,
                'in_transit_transfers' => $inTransitTransfers,
                'active_read_on_location' => $activeReadOnLocation,
                'total_guests' => $totalGuests,
                'total_lockers' => $totalLockers,
                'occupied_lockers' => $occupiedLockers,
                'total_deposits' => $totalDeposits,
                'avg_survey_rating' => $avgSurveyRating,
                'survey_count' => $surveyCount,
            ],
            'charts' => [
                'circulation_trend' => $trend,
                'catalog_pipeline' => $catalogPipeline,
                'top_subjects' => $topSubjects,
            ],
            'alerts' => [
                'overdue_items' => $overdueList,
            ],
            'recent_transactions' => $recentTransactions,
        ];
    }
}

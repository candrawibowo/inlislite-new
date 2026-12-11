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
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $today = Carbon::today();

        $totalMembers = Member::count();
        $activeMembers = Member::where('StatusAnggota_id', Member::STATUS_ACTIVE)->count();
        $totalCollections = Collection::count();
        $availableCollections = Collection::where('Status_id', Collection::STATUS_AVAILABLE)->count();
        $activeLoans = CollectionLoanItem::where('LoanStatus', 'Loan')->count();
        $overdueLoans = CollectionLoanItem::where('LoanStatus', 'Loan')
            ->where('DueDate', '<', $today)
            ->count();
        $totalFines = (float) Pelanggaran::sum('JumlahDenda');

        $pendingBookings = CollectionBooking::where('Status', 'PENDING')->count();
        $pendingProposals = AcquisitionProposal::where('Status', 'PENDING')->count();
        $inTransitTransfers = CollectionTransfer::where('Status', 'IN_TRANSIT')->count();
        $activeReadOnLocation = ReadOnLocation::whereNull('ReturnedAt')->count();
        $totalGuests = MemberGuest::count();
        $totalLockers = Locker::count();
        $occupiedLockers = Locker::where('Status', 'OCCUPIED')->count();
        $totalDeposits = DepositTransaction::count();
        $avgSurveyRating = round((float) (SurveyResponse::avg('Rating') ?? 0), 2);
        $surveyCount = SurveyResponse::count();

        // 6-month Circulation & Visitor Trend (Monthly)
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $today->copy()->startOfMonth()->subMonths($i);
            $monthStart = $month->copy()->startOfMonth();
            $monthEnd = $month->copy()->endOfMonth();

            $trend[] = [
                'date' => $month->format('Y-m'),
                'label' => $month->format('M Y'),
                'loans' => CollectionLoanItem::whereBetween('LoanDate', [$monthStart, $monthEnd])->count(),
                'returns' => CollectionLoanItem::whereBetween('ActualReturn', [$monthStart, $monthEnd])->count(),
                'guests' => MemberGuest::whereBetween('VisitedAt', [$monthStart, $monthEnd])->count(),
            ];
        }

        // Catalog MARC Pipeline Breakdown
        $catalogPipeline = [
            'siap_layan' => Catalog::where('WorkflowStatus', Catalog::STATUS_READY)->count(),
            'katalogisasi' => Catalog::where('WorkflowStatus', Catalog::STATUS_CATALOGING)->count(),
            'akuisisi_draft' => Catalog::where('WorkflowStatus', Catalog::STATUS_DRAFT)->count(),
            'karantina' => Catalog::where('WorkflowStatus', Catalog::STATUS_QUARANTINE)->count(),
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
        $overdueList = CollectionLoanItem::with(['member', 'collection'])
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

        $recentTransactions = CollectionLoanItem::with(['member', 'collection'])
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

        return ApiResponse::success([
            'metrics' => [
                'total_catalogs' => Catalog::count(),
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
        ]);
    }
}

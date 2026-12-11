<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Catalog;
use App\Models\CatalogArticle;
use App\Models\Collection;
use App\Models\CollectionLoanItem;
use App\Models\DepositTransaction;
use App\Models\LockerTransaction;
use App\Models\Member;
use App\Models\MemberGuest;
use App\Models\Pelanggaran;
use App\Models\ReadOnLocation;
use App\Models\SmsLog;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReportSettingController extends Controller
{
    public function reportOverview(Request $request): JsonResponse
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $domain = (string) $request->query('domain', 'circulation');
        $from = $request->query('from') ? Carbon::parse((string) $request->query('from'))->startOfDay() : null;
        $to = $request->query('to') ? Carbon::parse((string) $request->query('to'))->endOfDay() : null;

        $summary = [
            'members' => [
                'total' => Member::count(),
                'active' => Member::where('StatusAnggota_id', Member::STATUS_ACTIVE)->count(),
                'suspended' => Member::where('StatusAnggota_id', Member::STATUS_SUSPENDED)->count(),
            ],
            'catalogs' => [
                'total' => Catalog::count(),
                'ready_opac' => Catalog::where('WorkflowStatus', Catalog::STATUS_READY)->count(),
                'cataloging' => Catalog::where('WorkflowStatus', Catalog::STATUS_CATALOGING)->count(),
                'draft' => Catalog::where('WorkflowStatus', Catalog::STATUS_DRAFT)->count(),
                'quarantine' => Catalog::where('WorkflowStatus', Catalog::STATUS_QUARANTINE)->count(),
            ],
            'collections' => [
                'total' => Collection::count(),
                'available' => Collection::where('Status_id', Collection::STATUS_AVAILABLE)->count(),
                'loaned' => Collection::where('Status_id', Collection::STATUS_LOANED)->count(),
            ],
            'circulation' => [
                'total_loans' => CollectionLoanItem::count(),
                'active_loans' => CollectionLoanItem::where('LoanStatus', 'Loan')->count(),
                'returned_loans' => CollectionLoanItem::where('LoanStatus', 'Return')->count(),
                'total_violations' => Pelanggaran::count(),
                'total_fines' => (float) Pelanggaran::sum('JumlahDenda'),
            ],
            'services' => [
                'read_on_location_total' => ReadOnLocation::count(),
                'locker_transactions_total' => LockerTransaction::count(),
                'deposits_total' => DepositTransaction::count(),
                'guests_total' => MemberGuest::count(),
                'articles_total' => CatalogArticle::count(),
            ],
        ];

        $applyDate = function ($query, string $column) use ($from, $to) {
            if ($from) {
                $query->where($column, '>=', $from);
            }
            if ($to) {
                $query->where($column, '<=', $to);
            }

            return $query;
        };

        $rows = match ($domain) {
            'circulation' => $applyDate(CollectionLoanItem::with(['member', 'collection'])->latest('ID'), 'LoanDate')
                ->limit(100)->get()->map(fn ($i) => [
                    'loan_id' => $i->CollectionLoan_id,
                    'member_no' => $i->member?->MemberNo,
                    'member_name' => $i->member?->Fullname,
                    'barcode' => $i->collection?->NomorBarcode,
                    'title' => $i->collection?->Title,
                    'status' => $i->LoanStatus,
                    'loan_date' => $i->LoanDate?->format('Y-m-d'),
                    'due_date' => $i->DueDate?->format('Y-m-d'),
                ]),
            'members' => $applyDate(Member::orderByDesc('ID'), 'RegisterDate')
                ->limit(100)->get()->map(fn ($m) => [
                    'member_no' => $m->MemberNo,
                    'fullname' => $m->Fullname,
                    'status' => $m->status_label,
                    'register_date' => $m->RegisterDate?->format('Y-m-d'),
                    'end_date' => $m->EndDate?->format('Y-m-d'),
                ]),
            'catalogs' => $applyDate(Catalog::withCount('collections')->orderByDesc('ID'), 'CreateDate')
                ->limit(100)->get()->map(fn ($c) => [
                    'bibid' => $c->BIBID,
                    'title' => $c->Title,
                    'author' => $c->Author,
                    'call_number' => $c->CallNumber,
                    'workflow_status' => $c->WorkflowStatus,
                    'copies' => $c->collections_count,
                ]),
            'collections' => $applyDate(Collection::orderByDesc('ID'), 'CreateDate')
                ->limit(100)->get()->map(fn ($c) => [
                    'barcode' => $c->NomorBarcode,
                    'no_induk' => $c->NoInduk,
                    'title' => $c->Title,
                    'call_number' => $c->CallNumber,
                    'status' => $c->status_label,
                ]),
            'articles' => $applyDate(CatalogArticle::orderByDesc('ID'), 'CreateDate')
                ->limit(100)->get()->map(fn ($a) => [
                    'title' => $a->Title,
                    'author' => $a->Author,
                    'subject' => $a->Subject,
                    'pages' => $a->Pages,
                    'year' => $a->PublishYear,
                ]),
            'read_on_location' => $applyDate(ReadOnLocation::with('collection')->orderByDesc('ID'), 'ReadAt')
                ->limit(100)->get()->map(fn ($r) => [
                    'barcode' => $r->collection?->NomorBarcode,
                    'title' => $r->collection?->Title,
                    'member_no' => $r->MemberNo ?? 'Umum',
                    'location' => $r->LocationName,
                    'read_at' => $r->ReadAt?->format('Y-m-d H:i'),
                    'returned_at' => $r->ReturnedAt?->format('Y-m-d H:i') ?? 'Masih Dibaca',
                ]),
            'guests' => $applyDate(MemberGuest::orderByDesc('ID'), 'VisitedAt')
                ->limit(100)->get()->map(fn ($g) => [
                    'visitor_name' => $g->VisitorName,
                    'type' => $g->VisitorType,
                    'member_no' => $g->MemberNo ?? '-',
                    'purpose' => $g->Purpose,
                    'location' => $g->Location,
                    'visited_at' => $g->VisitedAt?->format('Y-m-d H:i'),
                ]),
            'deposits' => $applyDate(DepositTransaction::orderByDesc('ID'), 'ReceivedAt')
                ->limit(100)->get()->map(fn ($d) => [
                    'letter_no' => $d->LetterNo,
                    'thank_you_no' => $d->ThankYouLetterNo,
                    'publisher' => $d->PublisherName,
                    'title' => $d->Title,
                    'type' => $d->DepositType,
                    'copies' => $d->Copies,
                    'received_at' => $d->ReceivedAt?->format('Y-m-d'),
                ]),
            'lockers' => $applyDate(LockerTransaction::with('locker')->orderByDesc('ID'), 'CheckedInAt')
                ->limit(100)->get()->map(fn ($l) => [
                    'locker_code' => $l->locker?->Code,
                    'member_no' => $l->MemberNo,
                    'member_name' => $l->MemberName,
                    'checked_in' => $l->CheckedInAt?->format('Y-m-d H:i'),
                    'checked_out' => $l->CheckedOutAt?->format('Y-m-d H:i') ?? 'Aktif',
                ]),
            'opac' => Catalog::where('IsOPAC', true)->orderByDesc('ID')
                ->limit(100)->get()->map(fn ($c) => [
                    'bibid' => $c->BIBID,
                    'title' => $c->Title,
                    'author' => $c->Author,
                    'subject' => $c->Subject,
                    'call_number' => $c->CallNumber,
                ]),
            'violations' => $applyDate(Pelanggaran::with(['member', 'collection'])->orderByDesc('ID'), 'CreateDate')
                ->limit(100)->get()->map(fn ($p) => [
                    'loan_id' => $p->CollectionLoan_id,
                    'member_no' => $p->member?->MemberNo,
                    'member_name' => $p->member?->Fullname,
                    'barcode' => $p->collection?->NomorBarcode,
                    'fine' => $p->JumlahDenda,
                    'paid' => $p->Paid ? 'Lunas' : 'Belum',
                    'notes' => $p->Notes,
                ]),
            'sms' => $applyDate(SmsLog::orderByDesc('ID'), 'SentAt')
                ->limit(100)->get()->map(fn ($s) => [
                    'recipient' => $s->RecipientPhone,
                    'member_no' => $s->MemberNo ?? '-',
                    'category' => $s->Category,
                    'status' => $s->Status,
                    'message' => $s->Message,
                    'sent_at' => $s->SentAt?->format('Y-m-d H:i'),
                ]),
            default => [],
        };

        return ApiResponse::success([
            'domain' => $domain,
            'available_domains' => [
                'circulation',
                'members',
                'catalogs',
                'collections',
                'articles',
                'read_on_location',
                'guests',
                'deposits',
                'lockers',
                'opac',
                'violations',
                'sms',
            ],
            'summary' => $summary,
            'rows' => $rows,
        ]);
    }

    public function listSettings(): JsonResponse
    {
        $grouped = AppSetting::orderBy('Group')->orderBy('ID')->get()
            ->groupBy('Group')
            ->map(fn ($items) => $items->map(fn (AppSetting $s) => [
                'id' => $s->ID,
                'group' => $s->Group,
                'key' => $s->Key,
                'value' => $s->Value,
                'label' => $s->Label,
            ])->values());

        return ApiResponse::success($grouped);
    }

    public function updateSettings(Request $request, string $group): JsonResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array', 'min:1'],
            'settings.*.key' => ['required', 'string'],
            'settings.*.value' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data['settings'] as $entry) {
            AppSetting::where('Group', $group)
                ->where('Key', $entry['key'])
                ->update([
                    'Value' => $entry['value'],
                    'UpdateDate' => now(),
                ]);
        }

        AuditLogger::record($request, 'UPDATE_SETTINGS', 'settings', $group, ['count' => count($data['settings'])]);

        return ApiResponse::success(['group' => $group], "Pengaturan grup '{$group}' berhasil diperbarui");
    }

    public function legacyDbStatus(): JsonResponse
    {
        $config = config('database.connections.inlislite_legacy');
        try {
            $pdo = DB::connection('inlislite_legacy')->getPdo();
            $tables = ['users', 'members', 'collections', 'catalogs', 'collectionloans', 'collectionloanitems', 'pelanggaran'];
            $counts = [];
            foreach ($tables as $t) {
                try {
                    $counts[$t] = DB::connection('inlislite_legacy')->table($t)->count();
                } catch (Throwable) {
                    $counts[$t] = null;
                }
            }

            return ApiResponse::success([
                'connected' => (bool) $pdo,
                'host' => $config['host'] ?? null,
                'database' => $config['database'] ?? null,
                'tables' => $counts,
            ], 'Terhubung ke database MySQL inlislite3');
        } catch (Throwable $e) {
            return ApiResponse::success([
                'connected' => false,
                'host' => $config['host'] ?? '127.0.0.1',
                'database' => $config['database'] ?? 'inlislite3',
                'error' => $e->getMessage(),
                'tables' => [],
            ], 'Database legacy MySQL belum aktif (mode SQLite lokal digunakan)');
        }
    }
}

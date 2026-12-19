<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Member;
use App\Models\ReadOnLocation;
use App\Support\ApiResponse;
use App\Support\PublicLibraryLocations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicReadOnLocationController extends Controller
{
    private const DEFAULT_LIBRARY = 'Perpustakaan Pusat Penelitian Kelapa Sawit';

    /**
     * Daftar Perpustakaan (LocationLibrary) dan Ruang Baca (Locations)
     * untuk langkah awal Setting Lokasi kiosk Baca Ditempat.
     */
    public function locations(): JsonResponse
    {
        return ApiResponse::success([
            'libraries' => PublicLibraryLocations::grouped(),
        ]);
    }

    /**
     * Statistik ringkas Baca Ditempat hari ini (eksemplar & judul) untuk lokasi terpilih.
     */
    public function stats(Request $request): JsonResponse
    {
        $locationLibrary = trim((string) $request->query('location_library', ''));
        $location = trim((string) $request->query('location', ''));

        $stats = $this->computeTodayStats($locationLibrary, $location);

        $recentQuery = ReadOnLocation::query()
            ->join('collections', 'collections.ID', '=', 'bacaditempat.Collection_id')
            ->whereBetween('bacaditempat.ReadAt', [now()->startOfDay(), now()->endOfDay()])
            ->orderByDesc('bacaditempat.ID')
            ->limit(5);

        if ($location !== '') {
            $recentQuery->where('bacaditempat.LocationName', $location);
        }

        $recent = $recentQuery->get([
            'bacaditempat.ID as id',
            'collections.NomorBarcode as barcode',
            'collections.Title as title',
            'bacaditempat.VisitorName as visitor_name',
            'bacaditempat.MemberNo as member_no',
            'bacaditempat.ReadAt as read_at',
        ]);

        return ApiResponse::success([
            'eksemplar_today' => $stats['eksemplar_today'],
            'judul_today' => $stats['judul_today'],
            'recent' => $recent,
        ]);
    }

    /**
     * Validasi nomor anggota sebelum lanjut ke pindai barcode koleksi.
     */
    public function checkMember(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_no' => ['required', 'string', 'max:50'],
        ]);

        $memberNo = trim($data['member_no']);
        $member = Member::where('MemberNo', $memberNo)
            ->first(['ID', 'MemberNo', 'Fullname', 'PhotoUrl', 'StatusAnggota_id', 'EndDate']);

        if (! $member) {
            return ApiResponse::error(
                'MEMBER_NOT_FOUND',
                "Nomor anggota '{$memberNo}' tidak terdaftar di sistem.",
                404
            );
        }

        return ApiResponse::success([
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'photo_url' => $member->PhotoUrl,
            'status_id' => $member->StatusAnggota_id,
            'end_date' => $member->EndDate?->format('Y-m-d'),
        ], 'Data anggota ditemukan.');
    }

    /**
     * Catat koleksi yang dibaca di tempat oleh anggota maupun non-anggota.
     */
    public function scan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:64'],
            'is_member' => ['required', 'boolean'],
            'member_no' => ['nullable', 'string', 'max:50'],
            'location_library' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:120'],
        ]);

        $barcode = trim($data['barcode'], "* \t\n\r\0\x0B");
        $collection = Collection::where('NomorBarcode', $barcode)
            ->first(['ID', 'Catalog_id', 'NomorBarcode', 'Title', 'CallNumber', 'Author']);

        if (! $collection) {
            return ApiResponse::error(
                'COLLECTION_NOT_FOUND',
                "Koleksi dengan nomor barcode '{$barcode}' tidak ditemukan.",
                404
            );
        }

        $member = null;
        if ($data['is_member']) {
            $memberNo = trim((string) ($data['member_no'] ?? ''));
            if ($memberNo === '') {
                return ApiResponse::error('MEMBER_REQUIRED', 'Nomor anggota wajib diisi.', 422);
            }

            $member = Member::where('MemberNo', $memberNo)
                ->first(['ID', 'MemberNo', 'Fullname']);

            if (! $member) {
                return ApiResponse::error(
                    'MEMBER_NOT_FOUND',
                    "Nomor anggota '{$memberNo}' tidak terdaftar di sistem.",
                    422
                );
            }
        }

        $locationLibrary = trim($data['location_library']);
        $location = trim($data['location']);

        $record = DB::transaction(function () use ($collection, $member, $locationLibrary, $location) {
            return ReadOnLocation::create([
                'Collection_id' => $collection->ID,
                'Member_id' => $member?->ID,
                'MemberNo' => $member?->MemberNo,
                'NoPengunjung' => $member ? null : 'BUKAN_ANGGOTA',
                'VisitorName' => $member?->Fullname ?? 'Pengunjung Non-Anggota',
                'LocationName' => $location,
                'LocationLibraryName' => $locationLibrary,
                'ReadAt' => now(),
            ]);
        });

        $stats = $this->computeTodayStats($locationLibrary, $location);

        return ApiResponse::success([
            'id' => $record->ID,
            'barcode' => $collection->NomorBarcode,
            'title' => $collection->Title,
            'author' => $collection->Author,
            'call_number' => $collection->CallNumber,
            'visitor_name' => $record->VisitorName,
            'member_no' => $record->MemberNo,
            'read_at' => $record->ReadAt?->toIso8601String(),
            'eksemplar_today' => $stats['eksemplar_today'],
            'judul_today' => $stats['judul_today'],
        ], 'Koleksi berhasil dicatat sebagai baca di tempat.', 201);
    }

    /**
     * Hitung total eksemplar dan judul unik yang dibaca hari ini.
     *
     * @return array{eksemplar_today: int, judul_today: int}
     */
    private function computeTodayStats(string $locationLibrary, string $location): array
    {
        $baseQuery = ReadOnLocation::query()
            ->join('collections', 'collections.ID', '=', 'bacaditempat.Collection_id')
            ->whereBetween('bacaditempat.ReadAt', [now()->startOfDay(), now()->endOfDay()]);

        if ($locationLibrary !== '') {
            $baseQuery->where('bacaditempat.LocationLibraryName', $locationLibrary);
        }
        if ($location !== '') {
            $baseQuery->where('bacaditempat.LocationName', $location);
        }

        $eksemplarToday = (clone $baseQuery)->count();
        $judulToday = (clone $baseQuery)->distinct('collections.Catalog_id')->count('collections.Catalog_id');

        return [
            'eksemplar_today' => $eksemplarToday,
            'judul_today' => $judulToday,
        ];
    }
}

<?php

namespace App\Support;

use App\Models\Collection;
use App\Models\MasterReference;
use Illuminate\Support\Facades\Cache;

class PublicLibraryLocations
{
    public const LIBRARY_PPKS = 'Pusat Penelitian Kelapa Sawit';
    public const LIBRARY_KELILING = 'Perpustakaan Keliling';

    /**
     * Mengembalikan tepat 2 pilihan perpustakaan sesuai konfigurasi PPKS:
     * 1. Pusat Penelitian Kelapa Sawit
     * 2. Perpustakaan Keliling
     *
     * @return array<int, array{name: string, locations: array<int, string>}>
     */
    public static function grouped(): array
    {
        return Cache::remember('public_library_locations_v2', 120, function () {
            $ppksLocations = [];

            $masters = MasterReference::where('category', 'locations')
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['name']);

            foreach ($masters as $item) {
                $name = trim((string) $item->name);
                if ($name !== '') {
                    $ppksLocations[$name] = true;
                }
            }

            $collectionLocs = Collection::query()
                ->select('LocationName')
                ->whereNotNull('LocationName')
                ->distinct()
                ->get();

            foreach ($collectionLocs as $col) {
                $name = trim((string) $col->LocationName);
                if ($name !== '') {
                    $ppksLocations[$name] = true;
                }
            }

            if (empty($ppksLocations)) {
                $ppksLocations['Ruang Layanan Utama'] = true;
            }

            $ppksList = array_keys($ppksLocations);
            sort($ppksList);

            return [
                [
                    'name' => self::LIBRARY_PPKS,
                    'locations' => $ppksList,
                ],
                [
                    'name' => self::LIBRARY_KELILING,
                    'locations' => [
                        'Perpustakaan Keliling 01',
                    ],
                ],
            ];
        });
    }
}

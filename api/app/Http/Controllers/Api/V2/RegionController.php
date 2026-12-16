<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RegionController extends Controller
{
    public function provinces(): JsonResponse
    {
        $cacheKey = 'wilayah_provinces_v2';
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return ApiResponse::success($cached);
        }

        $raw = $this->fetchJson('https://www.emsifa.com/api-wilayah-indonesia/v2/provinces.json')
            ?? $this->fetchJson('https://wilayah.id/api/provinces.json')
            ?? [];

        $items = collect($raw)
            ->map(fn ($row) => [
                'code' => (string) ($row['code'] ?? $row['id'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
            ])
            ->filter(fn ($row) => $row['code'] !== '' && $row['name'] !== '')
            ->sortBy('name')
            ->values()
            ->all();

        if ($items !== []) {
            Cache::put($cacheKey, $items, 604800);
        }

        return ApiResponse::success($items);
    }

    public function regencies(string $provinceCode): JsonResponse
    {
        $code = preg_replace('/[^0-9.]/', '', $provinceCode);
        if ($code === '') {
            return ApiResponse::error('INVALID_PROVINCE_CODE', 'Kode provinsi tidak valid.', 422);
        }

        $cacheKey = "wilayah_regencies_{$code}_v2";
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return ApiResponse::success($cached);
        }

        $raw = $this->fetchJson("https://www.emsifa.com/api-wilayah-indonesia/v2/regencies/{$code}.json")
            ?? $this->fetchJson("https://wilayah.id/api/regencies/{$code}.json")
            ?? [];

        $items = collect($raw)
            ->map(fn ($row) => [
                'code' => (string) ($row['code'] ?? $row['id'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
            ])
            ->filter(fn ($row) => $row['code'] !== '' && $row['name'] !== '')
            ->sortBy('name')
            ->values()
            ->all();

        if ($items !== []) {
            Cache::put($cacheKey, $items, 604800);
        }

        return ApiResponse::success($items);
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function fetchJson(string $url): ?array
    {
        try {
            $resp = Http::timeout(8)->get($url);
            if (! $resp->successful()) {
                return null;
            }
            $json = $resp->json();
            if (isset($json['data']) && is_array($json['data'])) {
                return $json['data'];
            }

            return is_array($json) ? $json : null;
        } catch (\Throwable) {
            return null;
        }
    }
}

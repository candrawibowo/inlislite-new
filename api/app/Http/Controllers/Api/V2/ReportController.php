<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Services\ReportQueryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private readonly ReportQueryService $reportService)
    {
    }

    public function filterOptions(): JsonResponse
    {
        return ApiResponse::success($this->reportService->filterOptions());
    }

    public function run(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'group' => ['required', 'string', 'max:50'],
            'report' => ['required', 'string', 'max:80'],
            'mode' => ['nullable', 'in:frequency,detail'],
            'periode' => ['nullable', 'in:harian,bulanan,tahunan'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'from_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'from_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'to_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'to_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'from_year_only' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'to_year_only' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'rank' => ['nullable', 'integer', 'min:1', 'max:500'],
            'criteria' => ['nullable', 'string'],
            'flags' => ['nullable', 'string'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'all' => ['nullable', 'boolean'],
        ]);

        $criteria = [];
        if (! empty($validated['criteria'])) {
            $decoded = json_decode($validated['criteria'], true);
            if (is_array($decoded)) {
                $criteria = $decoded;
            }
        }

        $flags = [];
        if (! empty($validated['flags'])) {
            $decoded = json_decode($validated['flags'], true);
            if (is_array($decoded)) {
                $flags = $decoded;
            }
        }

        $result = $this->reportService->run([
            ...$validated,
            'criteria' => $criteria,
            'flags' => $flags,
        ]);

        return ApiResponse::success($result);
    }
}

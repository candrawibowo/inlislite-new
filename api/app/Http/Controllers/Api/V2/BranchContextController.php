<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use App\Support\BranchAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchContextController extends Controller
{
    /**
     * Return the authenticated user's branch context and branch read/write capabilities.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $branchCode = BranchAccess::userBranch($user);

        $branches = array_map(
            static fn (array $branch): array => [
                'code' => $branch['code'],
                'label' => $branch['label'],
                'can_read' => true,
                'can_write' => BranchAccess::canWrite($user, $branch['code']),
            ],
            BranchAccess::branches()
        );

        return ApiResponse::success([
            'branch_code' => $branchCode,
            'branch_label' => BranchAccess::label($branchCode),
            'can_write_all_branches' => ! BranchAccess::isMarihat($user),
            'branches' => $branches,
        ]);
    }
}

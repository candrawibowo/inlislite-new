<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with('role')->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return ApiResponse::error('INVALID_CREDENTIALS', 'Email atau password tidak valid.', 401);
        }

        if ($user->is_active === false) {
            return ApiResponse::error('USER_INACTIVE', 'Akun petugas ini sedang dinonaktifkan.', 403);
        }

        // Batasi masa berlaku token & hapus token lama agar tabel personal_access_tokens
        // tidak membengkak (lookup token dilakukan di setiap request API).
        $user->tokens()->where('name', 'backoffice-spa')->delete();
        $token = $user->createToken('backoffice-spa', ['*'], now()->addHours(12))->plainTextToken;

        $request->setUserResolver(fn () => $user);
        AuditLogger::record($request, 'LOGIN', 'auth', $user->id, ['email' => $user->email]);

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUser($user),
        ], 'Login berhasil');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('role');

        return ApiResponse::success($this->formatUser($user));
    }

    public function logout(Request $request): JsonResponse
    {
        AuditLogger::record($request, 'LOGOUT', 'auth', $request->user()?->id);
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Logout berhasil');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return ApiResponse::error('INVALID_CURRENT_PASSWORD', 'Password saat ini tidak sesuai.', 422);
        }

        $user->update([
            'password' => Hash::make($data['new_password']),
        ]);

        AuditLogger::record($request, 'CHANGE_PASSWORD', 'auth', $user->id);

        return ApiResponse::success(null, 'Password berhasil diperbarui.');
    }

    public function myLogs(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));

        $likeOp = \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $query = AuditLog::where('user_id', $request->user()->id);
        if ($search !== '') {
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('action', $likeOp, "%{$search}%")
                    ->orWhere('resource', $likeOp, "%{$search}%");
            });
        }

        $paginator = $query->orderByDesc('created_at')->paginate($perPage);
        $paginator->getCollection()->transform(fn (AuditLog $log) => [
            'id' => $log->id,
            'action' => $log->action,
            'resource' => $log->resource,
            'resource_id' => $log->resource_id,
            'ip_address' => $log->ip_address,
            'payload' => $log->payload,
            'created_at' => $log->created_at?->toIso8601String(),
        ]);

        return ApiResponse::paginated($paginator);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->name ?? 'Pustakawan Admin',
            'role_slug' => $user->role?->slug ?? 'super-admin',
            'permissions' => $user->role?->permissions ?? ['dashboard.view', 'circulation.*', 'members.*'],
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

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

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
        ], [
            'email.required' => 'Email petugas wajib diisi.',
            'email.email' => 'Format email tidak valid. Gunakan format seperti nama@perpustakaan.go.id.',
        ]);

        if (! Schema::hasTable('password_reset_tokens')) {
            return ApiResponse::error('SERVICE_UNAVAILABLE', 'Fitur reset password belum siap.', 503);
        }

        $email = strtolower(trim($data['email']));
        $user = User::where('email', $email)->first();

        if (! $user) {
            return ApiResponse::error(
                'EMAIL_NOT_FOUND',
                'Email tidak terdaftar sebagai akun petugas Back Office.',
                404
            );
        }

        if ($user->is_active === false) {
            return ApiResponse::error(
                'USER_INACTIVE',
                'Akun petugas ini sedang dinonaktifkan. Hubungi Super Admin.',
                403
            );
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        try {
            Mail::raw(
                "Halo {$user->name},\n\n"
                ."Kode verifikasi reset password Back Office Iopri Library (PPKS) Anda adalah:\n\n"
                ."{$otp}\n\n"
                ."Kode berlaku selama 30 menit. Jika Anda tidak meminta reset password, abaikan email ini.\n\n"
                ."Salam,\nPerpustakaan Pusat Penelitian Kelapa Sawit",
                function ($message) use ($email) {
                    $message->to($email)->subject('Kode Reset Password — Iopri Library Back Office');
                }
            );
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email reset password backoffice', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
        }

        AuditLogger::record($request, 'FORGOT_PASSWORD_REQUEST', 'auth', $user->id, ['email' => $email]);

        return ApiResponse::success(
            ['expires_in_minutes' => 30],
            'Kode verifikasi reset password telah dikirim ke email Anda. Berlaku selama 30 menit.'
        );
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Schema::hasTable('password_reset_tokens')) {
            return ApiResponse::error('SERVICE_UNAVAILABLE', 'Fitur reset password belum siap.', 503);
        }

        $email = strtolower(trim($data['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || ! Hash::check($data['token'], $record->token)) {
            return ApiResponse::error('INVALID_RESET_TOKEN', 'Kode verifikasi tidak valid.', 422);
        }

        if ($record->created_at && now()->diffInMinutes($record->created_at) > 30) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return ApiResponse::error('EXPIRED_RESET_TOKEN', 'Kode verifikasi sudah kedaluwarsa. Silakan minta kode baru.', 422);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return ApiResponse::error('USER_NOT_FOUND', 'Akun tidak ditemukan.', 404);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        $user->tokens()->delete();
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        $request->setUserResolver(fn () => $user);
        AuditLogger::record($request, 'RESET_PASSWORD', 'auth', $user->id, ['email' => $email]);

        return ApiResponse::success(null, 'Password berhasil direset. Silakan masuk dengan password baru Anda.');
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
        $branchCode = \App\Support\BranchAccess::userBranch($user);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->name ?? 'Pustakawan Admin',
            'role_slug' => $user->role?->slug ?? 'super-admin',
            'branch_code' => $branchCode,
            'branch_label' => \App\Support\BranchAccess::label($branchCode),
            'can_write_all_branches' => ! \App\Support\BranchAccess::isMarihat($user),
            'permissions' => $user->role?->permissions ?? ['dashboard.view', 'circulation.*', 'members.*'],
        ];
    }
}

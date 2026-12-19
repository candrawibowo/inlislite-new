<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminRbacController extends Controller
{
    public function listUsers(): JsonResponse
    {
        $users = User::with('role')->orderBy('id')->get()->map(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role_id' => $u->role_id,
            'role_name' => $u->role?->name ?? '-',
            'is_active' => (bool) ($u->is_active ?? true),
            'created_at' => $u->created_at?->format('Y-m-d'),
        ]);

        return ApiResponse::success($users);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
            'is_active' => true,
        ]);

        AuditLogger::record($request, 'CREATE_USER', 'users', $user->id, ['email' => $user->email]);

        return ApiResponse::success(['id' => $user->id, 'email' => $user->email], 'Petugas baru berhasil dibuat', 201);
    }

    public function updateUser(Request $request, int $id): JsonResponse
    {
        $user = User::find($id);
        if (! $user) {
            return ApiResponse::error('USER_NOT_FOUND', 'Petugas tidak ditemukan.', 404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'role_id' => ['sometimes', 'integer', 'exists:roles,id'],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['sometimes', 'nullable', 'string', 'min:6'],
        ]);

        if (isset($data['name'])) {
            $user->name = $data['name'];
        }
        if (isset($data['role_id'])) {
            $user->role_id = $data['role_id'];
        }
        if (array_key_exists('is_active', $data)) {
            if ($user->id === $request->user()?->id && ! (bool) $data['is_active']) {
                return ApiResponse::error('SELF_DEACTIVATE_FORBIDDEN', 'Tidak dapat menonaktifkan akun Anda sendiri.', 422);
            }
            $user->is_active = (bool) $data['is_active'];
        }
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        AuditLogger::record($request, 'UPDATE_USER', 'users', $user->id, ['role_id' => $user->role_id, 'is_active' => $user->is_active]);

        return ApiResponse::success(['id' => $user->id], 'Data petugas diperbarui');
    }

    public function listRoles(): JsonResponse
    {
        $roles = Role::withCount('users')->orderBy('id')->get()->map(fn (Role $r) => [
            'id' => $r->id,
            'name' => $r->name,
            'slug' => $r->slug,
            'permissions' => $r->permissions ?? [],
            'users_count' => $r->users_count,
        ]);

        return ApiResponse::success($roles);
    }

    public function storeRole(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string'],
        ]);

        $slug = Str::slug($data['name']);
        if (Role::where('slug', $slug)->exists()) {
            return ApiResponse::error('ROLE_EXISTS', 'Nama peran sudah terdaftar.', 422);
        }

        $role = Role::create([
            'name' => $data['name'],
            'slug' => $slug,
            'permissions' => array_values(array_unique($data['permissions'])),
        ]);

        AuditLogger::record($request, 'CREATE_ROLE', 'roles', $role->id, ['name' => $role->name]);

        return ApiResponse::success(['id' => $role->id, 'slug' => $role->slug], 'Peran RBAC berhasil dibuat', 201);
    }

    public function updateRole(Request $request, int $id): JsonResponse
    {
        $role = Role::find($id);
        if (! $role) {
            return ApiResponse::error('ROLE_NOT_FOUND', 'Peran tidak ditemukan.', 404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string'],
        ]);

        $role->update([
            'name' => $data['name'] ?? $role->name,
            'permissions' => array_values(array_unique($data['permissions'])),
        ]);

        AuditLogger::record($request, 'UPDATE_ROLE', 'roles', $role->id, ['permissions_count' => count($role->permissions)]);

        return ApiResponse::success(['id' => $role->id], 'Izin peran berhasil diperbarui');
    }

    public function listAuditLogs(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $resource = trim((string) $request->query('resource', ''));
        $search = trim((string) $request->query('search', ''));

        $likeOp = \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $query = AuditLog::query()->orderByDesc('id');
        if ($resource !== '') {
            $query->where('resource', $resource);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('action', $likeOp, "%{$search}%")
                    ->orWhere('user_name', $likeOp, "%{$search}%")
                    ->orWhere('resource_id', $likeOp, "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (AuditLog $log) => [
            'id' => $log->id,
            'user_name' => $log->user_name,
            'action' => $log->action,
            'resource' => $log->resource,
            'resource_id' => $log->resource_id,
            'ip_address' => $log->ip_address,
            'payload' => $log->payload,
            'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
        ]);

        return ApiResponse::paginated($paginator);
    }
}

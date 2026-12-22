<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user()?->loadMissing('role');

        if (! $user) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi login tidak valid.', 401);
        }

        if ($user->is_active === false) {
            return ApiResponse::error('USER_INACTIVE', 'Akun petugas ini sedang dinonaktifkan.', 403);
        }

        $permissions = $user->role?->permissions ?? [];
        [$domainPrefix, $requiredAction] = array_pad(explode('.', $permission, 2), 2, '*');
        $domain = $domainPrefix.'.*';

        $allowed = in_array('*', $permissions, true)
            || in_array($permission, $permissions, true)
            || in_array($domain, $permissions, true);

        if (! $allowed && $requiredAction === '*') {
            $isRead = in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
            foreach ($permissions as $granted) {
                if (! is_string($granted) || ! str_starts_with($granted, $domainPrefix.'.')) {
                    continue;
                }
                if ($isRead || ! str_ends_with($granted, '.view')) {
                    $allowed = true;
                    break;
                }
            }
        }

        if (! $allowed) {
            return ApiResponse::error(
                'FORBIDDEN',
                "Anda tidak memiliki izin '{$permission}' untuk aksi ini.",
                403
            );
        }

        return $next($request);
    }
}

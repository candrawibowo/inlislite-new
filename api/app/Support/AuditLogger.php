<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogger
{
    public static function record(
        Request $request,
        string $action,
        string $resource,
        string|int|null $resourceId = null,
        array $payload = []
    ): void {
        $user = $request->user();

        AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'System',
            'action' => $action,
            'resource' => $resource,
            'resource_id' => $resourceId !== null ? (string) $resourceId : null,
            'ip_address' => $request->ip(),
            'payload' => $payload,
            'created_at' => now(),
        ]);
    }
}

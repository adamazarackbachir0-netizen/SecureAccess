<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogger
{
    public function record(
        Request $request,
        string $action,
        string $result,
        string $description,
        ?User $user = null,
        ?string $resourceType = null,
        ?string $resourceId = null,
        ?array $userFingerprint = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $user?->id ?? $request->user()?->id,
            'action' => $action,
            'description' => $description,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'accepted_language' => $request->header('Accept-Language'),
            'user_fingerprint' => $userFingerprint,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'result' => $result,
            'created_at' => now(),
        ]);
    }
}

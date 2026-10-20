<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public function log(string $action, ?string $entityType = null, ?int $entityId = null, ?string $track = null, array $meta = []): void
    {
        AuditLog::create([
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'track' => $track,
            'performed_by' => Auth::id(),
            'ip_address' => Request::ip(),
            'meta' => $meta ?: null,
        ]);
    }
}

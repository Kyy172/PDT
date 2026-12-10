<?php

namespace App\Domain\Core\Services;

use App\Domain\Core\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AuditService
{
    /**
     * Catat jejak audit ke Node 1 Core tanpa menggagalkan transaksi domain jika Core sedang terdegradasi.
     */
    public function record(
        string $action,
        string $node,
        string $entityType,
        ?string $entityId,
        string $summary,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            $user = Auth::user();
            $request = request();

            AuditLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'System/CLI',
                'role_slug' => $user?->role_slug ?? 'system',
                'action' => $action,
                'node' => $node,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'summary' => mb_substr($summary, 0, 255),
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? mb_substr((string) $request->userAgent(), 0, 255) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Degradasi aman bila Node 1 Core sedang tidak dapat dijangkau
        }
    }
}

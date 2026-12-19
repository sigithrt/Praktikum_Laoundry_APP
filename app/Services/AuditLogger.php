<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * Catat jejak audit untuk kejadian penting dalam sistem.
     */
    public function log(
        string $action,
        Model $subject,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $branchId = null,
        ?User $actor = null
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $resolvedBranchId = $branchId
            ?? (isset($subject->branch_id) ? (int) $subject->branch_id : null)
            ?? app(BranchContext::class)->getActiveBranchId();

        $request = request();

        return AuditLog::create([
            'user_id'      => $resolvedActor?->id,
            'branch_id'    => $resolvedBranchId,
            'action'       => $action,
            'subject_type' => $subject::class,
            'subject_id'   => (int) $subject->getKey(),
            'old_values'   => $oldValues,
            'new_values'   => $newValues,
            'ip_address'   => $request?->ip(),
            'user_agent'   => $request ? substr((string) $request->userAgent(), 0, 500) : null,
            'created_at'   => now(),
        ]);
    }
}

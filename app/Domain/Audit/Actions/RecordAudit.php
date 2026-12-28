<?php

namespace App\Domain\Audit\Actions;

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class RecordAudit
{
    /** @param array<string, mixed> $context Never pass secrets, tokens or identity data. */
    public function __invoke(string $action, ?Model $subject = null, array $context = [], ?string $actorId = null): AuditLog
    {
        return AuditLog::create([
            'actor_id' => $actorId ?? auth()->id(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'context' => $context ?: null,
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);
    }
}

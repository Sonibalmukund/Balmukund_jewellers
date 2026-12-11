<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    private const SENSITIVE_KEYS = ['password', 'password_confirmation', 'remember_token', 'token'];

    public function record(
        string $action,
        Model $entity,
        ?User $actor = null,
        ?array $before = null,
        ?array $after = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'actor_user_id' => $actor?->getKey(),
            'action' => $action,
            'entity_type' => $entity->getMorphClass(),
            'entity_id' => (string) $entity->getKey(),
            'before_json' => $this->scrub($before),
            'after_json' => $this->scrub($after),
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
            'created_at' => now(),
        ]);
    }

    private function scrub(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        foreach (self::SENSITIVE_KEYS as $key) {
            unset($data[$key]);
        }

        return $data;
    }
}

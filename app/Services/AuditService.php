<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Support\Str;

class AuditService
{
    public function logUser(
        User $actor,
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?string $examId = null,
        ?string $reason = null,
        ?array $before = null,
        ?array $after = null,
    ): AuditEvent {
        return AuditEvent::create([
            'id' => (string) Str::ulid(),
            'tenant_id' => $actor->tenant_id,
            'actor_kind' => 'user',
            'actor_user_id' => $actor->id,
            'actor_platform_admin_id' => null,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'exam_id' => $examId,
            'reason' => $reason,
            'before_data' => $before,
            'after_data' => $after,
            'request_id' => request()?->attributes->get('correlation_id'),
            'created_at' => now('UTC'),
        ]);
    }

    public function logPlatform(
        PlatformAdmin $actor,
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?string $tenantId = null,
        ?string $reason = null,
        ?array $before = null,
        ?array $after = null,
    ): AuditEvent {
        return AuditEvent::create([
            'id' => (string) Str::ulid(),
            'tenant_id' => $tenantId,
            'actor_kind' => 'platform',
            'actor_user_id' => null,
            'actor_platform_admin_id' => $actor->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'exam_id' => null,
            'reason' => $reason,
            'before_data' => $before,
            'after_data' => $after,
            'request_id' => request()?->attributes->get('correlation_id'),
            'created_at' => now('UTC'),
        ]);
    }

    public function logSystem(
        ?string $tenantId,
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?string $examId = null,
        ?string $reason = null,
        ?array $before = null,
        ?array $after = null,
    ): AuditEvent {
        return AuditEvent::create([
            'id' => (string) Str::ulid(),
            'tenant_id' => $tenantId,
            'actor_kind' => 'system',
            'actor_user_id' => null,
            'actor_platform_admin_id' => null,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'exam_id' => $examId,
            'reason' => $reason,
            'before_data' => $before,
            'after_data' => $after,
            'request_id' => request()?->attributes->get('correlation_id'),
            'created_at' => now('UTC'),
        ]);
    }
}

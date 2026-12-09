<?php

namespace App\Support;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Records sensitive administrator actions (docs/10-SECURITY.md). Always called
 * inside the transaction that performs the action, so the trail and the change
 * commit or roll back together.
 */
class AuditLogger
{
    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(User $actor, string $action, Model $entity, array $metadata = []): void
    {
        $log = new AdminAuditLog;
        $log->actor_user_id = $actor->getKey();
        $log->action = $action;
        $log->entity_type = $entity->getTable();
        $log->entity_id = $entity->getKey();
        $log->metadata = $metadata === [] ? null : $metadata;
        $log->ip_address = $this->request->ip();
        $log->save();
    }
}

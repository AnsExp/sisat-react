<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AuditLog
 */
class AuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => $this->user?->name,
            'table' => $this->table,
            'table_label' => AuditLog::TABLES[$this->table] ?? $this->table,
            'record_id' => $this->record_id,
            'action' => $this->action,
            'action_label' => AuditLog::ACTIONS[$this->action] ?? $this->action,
            'ip_address' => $this->ip_address,
            'agent' => $this->agent,
            'old_data' => $this->old_data,
            'new_data' => $this->new_data,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

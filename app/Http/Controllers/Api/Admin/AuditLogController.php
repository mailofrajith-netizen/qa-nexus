<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends ApiController
{
    /** GET /admin/audit-logs?action=transfer&user_id=3&page=1 */
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::with('user')->latest('id');
        if ($action = $request->query('action')) {
            $query->where('action', 'like', "$action%");
        }
        if ($userId = $request->query('user_id')) {
            $query->where('user_id', $userId);
        }

        return $this->paginated($query->paginate($this->perPage()), fn (AuditLog $l) => [
            'id' => $l->id,
            'action' => $l->action,
            'entity_type' => $l->entity_type,
            'entity_id' => $l->entity_id,
            'details' => $l->details,
            'ip_address' => $l->ip_address,
            'user' => $l->user ? ['id' => $l->user->id, 'name' => $l->user->name, 'role' => $l->user->role] : null,
            'created_at' => $l->created_at?->toIso8601String(),
        ]);
    }
}

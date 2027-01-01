<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActivityLogger
{
    public function log(
        int|string $projectIdOrUserId,
        int|string $userIdOrAction,
        string|array $actionOrMessage = '',
        array $details = [],
        ?int $taskId = null
    ): void {
        if (! Schema::hasTable('activity_logs')) {
            return;
        }

        // Support both TaskController call: log($userId, $action, $message, $details)
        // and explicit call: log($projectId, $userId, $actionType, $details, $taskId)
        if (is_string($userIdOrAction)) {
            $userId = (int) $projectIdOrUserId;
            $actionType = $userIdOrAction;
            $message = is_string($actionOrMessage) ? $actionOrMessage : '';
            $projectId = isset($details['project_id']) ? (int) $details['project_id'] : null;
            $taskId = $taskId ?? (isset($details['task_id']) ? (int) $details['task_id'] : null);
        } else {
            $projectId = (int) $projectIdOrUserId;
            $userId = (int) $userIdOrAction;
            $actionType = is_string($actionOrMessage) ? $actionOrMessage : 'activity.logged';
            $message = $details['message'] ?? '';
        }

        $payload = [];

        if ($projectId !== null && Schema::hasColumn('activity_logs', 'project_id')) {
            $payload['project_id'] = $projectId;
        }

        if (Schema::hasColumn('activity_logs', 'user_id')) {
            $payload['user_id'] = $userId;
        } elseif (Schema::hasColumn('activity_logs', 'actor_id')) {
            $payload['actor_id'] = $userId;
        }

        if ($taskId !== null && Schema::hasColumn('activity_logs', 'task_id')) {
            $payload['task_id'] = $taskId;
        }

        if (Schema::hasColumn('activity_logs', 'action_type')) {
            $payload['action_type'] = $actionType;
        } elseif (Schema::hasColumn('activity_logs', 'action')) {
            $payload['action'] = $actionType;
        }

        if (Schema::hasColumn('activity_logs', 'description')) {
            $payload['description'] = $message;
        }

        $meta = array_merge($details, ['message' => $message]);

        if (Schema::hasColumn('activity_logs', 'details')) {
            $payload['details'] = json_encode($meta);
        } elseif (Schema::hasColumn('activity_logs', 'new_value_json')) {
            $payload['new_value_json'] = json_encode($meta);
        }

        if (Schema::hasColumn('activity_logs', 'created_at')) {
            $payload['created_at'] = now();
        }

        if (Schema::hasColumn('activity_logs', 'updated_at')) {
            $payload['updated_at'] = now();
        }

        DB::table('activity_logs')->insert($payload);
    }
}

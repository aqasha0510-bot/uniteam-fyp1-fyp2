<?php

namespace App\Services;

use App\Models\ActivityLog;

class ActivityLogger
{
    public static function record(
        int $userId,
        string $actionType,
        string $description,
        ?int $projectId = null,
        ?int $taskId = null,
        array $metadata = []
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $userId,
            'project_id' => $projectId,
            'task_id' => $taskId,
            'action_type' => $actionType,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'project_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'priority' => ['nullable', 'in:low,medium,high'],
            'difficulty' => ['nullable', 'in:easy,medium,hard'],
            'due_at' => ['required', 'date', 'after:now'],
            'assignee_ids' => ['nullable', 'array'],
            'assignee_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $task = Task::create([
            'project_id' => $data['project_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
            'difficulty' => $data['difficulty'] ?? 'medium',
            'due_at' => $data['due_at'],
            'status' => 'pending',
        ]);

        if (!empty($data['assignee_ids'])) {
            $task->assignees()->sync($data['assignee_ids']);
        }

        $logger->log(
            $request->user()->id,
            'task.created',
            "Created task: {$task->title}",
            ['task_id' => $task->id, 'project_id' => $task->project_id]
        );

        return response()->json($task->load('assignees:id,name,email'), 201);
    }

    public function acknowledge(Request $request, Task $task, ActivityLogger $logger)
    {
        $isAssignee = $task->assignees()->where('user_id', $request->user()->id)->exists();
        if (!$isAssignee) {
            return response()->json(['message' => 'Forbidden. Not assigned to this task.'], 403);
        }

        $data = $request->validate([
            'flag_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $task->update([
            'acknowledged_at' => now(),
            'flag_comment' => $data['flag_comment'] ?? null,
        ]);

        $logger->log(
            $request->user()->id,
            'task.acknowledged',
            "Acknowledged task: {$task->title}",
            ['task_id' => $task->id]
        );

        return response()->json($task);
    }

    public function updateStatus(Request $request, Task $task, ActivityLogger $logger)
    {
        $isAssignee = $task->assignees()->where('user_id', $request->user()->id)->exists();
        if (!$isAssignee && $request->user()->role !== 'lecturer') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed'],
        ]);

        $task->update(['status' => $data['status']]);

        $logger->log(
            $request->user()->id,
            'task.status_updated',
            "Updated task status to {$data['status']}",
            ['task_id' => $task->id, 'status' => $data['status']]
        );

        return response()->json($task);
    }
}

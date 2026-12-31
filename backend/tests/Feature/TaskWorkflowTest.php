<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createProjectContext(): array
    {
        $leader = User::factory()->create(['role' => 'student']);
        $assignee = User::factory()->create(['role' => 'student']);
        $outsider = User::factory()->create(['role' => 'student']);
        $lecturer = User::factory()->create(['role' => 'lecturer']);

        $payload = [
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('projects', 'title')) {
            $payload['title'] = 'UniTeam Module 3 Project';
        } elseif (Schema::hasColumn('projects', 'name')) {
            $payload['name'] = 'UniTeam Module 3 Project';
        }

        if (Schema::hasColumn('projects', 'created_by')) {
            $payload['created_by'] = $leader->id;
        }

        $projectId = DB::table('projects')->insertGetId($payload);

        if (Schema::hasTable('project_members')
            && Schema::hasColumn('project_members', 'project_id')
            && Schema::hasColumn('project_members', 'user_id')
        ) {
            $memberRows = [];

            foreach ([
                ['user_id' => $leader->id, 'role' => 'leader'],
                ['user_id' => $assignee->id, 'role' => 'member'],
            ] as $member) {
                $row = [
                    'project_id' => $projectId,
                    'user_id' => $member['user_id'],
                ];

                if (Schema::hasColumn('project_members', 'role')) {
                    $row['role'] = $member['role'];
                }

                if (Schema::hasColumn('project_members', 'created_at')) {
                    $row['created_at'] = now();
                }

                if (Schema::hasColumn('project_members', 'updated_at')) {
                    $row['updated_at'] = now();
                }

                $memberRows[] = $row;
            }

            DB::table('project_members')->insert($memberRows);
        }


        return compact('leader', 'assignee', 'outsider', 'lecturer', 'projectId');
    }

    public function test_past_deadline_is_rejected(): void
    {
        ['leader' => $leader, 'projectId' => $projectId] = $this->createProjectContext();
        Sanctum::actingAs($leader);

        $this->postJson('/api/tasks', [
            'project_id' => $projectId,
            'title' => 'Invalid Past Task',
            'due_at' => now()->subDay()->toISOString(),
        ])->assertStatus(422);
    }

    public function test_assignee_can_acknowledge_task(): void
    {
        ['assignee' => $assignee, 'projectId' => $projectId] = $this->createProjectContext();

        $task = Task::create([
            'project_id' => $projectId,
            'title' => 'Implement Module 3 API',
            'status' => 'pending',
            'due_at' => now()->addDays(3),
        ]);

        if (Schema::hasTable('task_assignees')) {
            DB::table('task_assignees')->insert([
                'task_id' => $task->id,
                'user_id' => $assignee->id,
            ]);
        }

        Sanctum::actingAs($assignee);

        $this->postJson("/api/tasks/{$task->id}/acknowledge", [
            'flag_comment' => 'Acknowledged, starting now.',
        ])->assertOk();
    }

    public function test_assignee_can_update_task_status(): void
    {
        ['assignee' => $assignee, 'projectId' => $projectId] = $this->createProjectContext();

        $task = Task::create([
            'project_id' => $projectId,
            'title' => 'Write Feature Tests',
            'status' => 'pending',
            'due_at' => now()->addDays(5),
        ]);

        if (Schema::hasTable('task_assignees')) {
            DB::table('task_assignees')->insert([
                'task_id' => $task->id,
                'user_id' => $assignee->id,
            ]);
        }

        Sanctum::actingAs($assignee);

        $this->patchJson("/api/tasks/{$task->id}/status", [
            'status' => 'in_progress',
        ])->assertOk();

        $this->patchJson("/api/tasks/{$task->id}/status", [
            'status' => 'completed',
        ])->assertOk();
    }

    public function test_non_assignee_cannot_mutate_task(): void
    {
        ['outsider' => $outsider, 'projectId' => $projectId] = $this->createProjectContext();

        $task = Task::create([
            'project_id' => $projectId,
            'title' => 'Restricted Task',
            'status' => 'pending',
            'due_at' => now()->addDays(2),
        ]);

        Sanctum::actingAs($outsider);

        $this->postJson("/api/tasks/{$task->id}/acknowledge")->assertForbidden();
        $this->patchJson("/api/tasks/{$task->id}/status", [
            'status' => 'in_progress',
        ])->assertForbidden();
    }
}

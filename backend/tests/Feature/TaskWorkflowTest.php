<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_past_deadline_is_rejected(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', [
            'project_id' => 1,
            'title' => 'Invalid Past Task',
            'due_at' => now()->subDay()->toISOString(),
        ])->assertStatus(422);
    }
}

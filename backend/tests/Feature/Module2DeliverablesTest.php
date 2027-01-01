<?php

namespace Tests\Feature;

use App\Models\Deliverable;
use App\Models\Notification;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Module2DeliverablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_create_project_and_add_member(): void
    {
        $leader = User::factory()->create(['role' => 'student']);
        $member = User::factory()->create(['role' => 'student']);

        $projectRes = $this->actingAs($leader, 'sanctum')
            ->postJson('/api/projects', [
                'title' => 'UniTeam FYP',
                'course_code' => 'SEB401',
            ])
            ->assertCreated();

        $projectId = $projectRes->json('id');

        $this->actingAs($leader, 'sanctum')
            ->postJson("/api/projects/{$projectId}/members", [
                'user_id' => $member->id,
                'member_role' => 'member',
            ])
            ->assertCreated();
    }

    public function test_revision_enforces_10mb_cap_and_accepts_cloud_url(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['role' => 'student']);
        $project = Project::create([
            'title' => 'UniTeam FYP',
            'created_by' => $user->id,
            'status' => 'active',
        ]);
        $deliverable = Deliverable::create([
            'project_id' => $project->id,
            'title' => 'SRS Draft',
        ]);

        // Over 10 MB -> 422
        $oversized = UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf');
        $this->actingAs($user, 'sanctum')
            ->withHeader('Accept', 'application/json')
            ->post("/api/deliverables/{$deliverable->id}/revisions", ['file' => $oversized])
            ->assertStatus(422);

        // Under 10 MB -> 201
        $validFile = UploadedFile::fake()->create('srs.pdf', 1024, 'application/pdf');
        $this->actingAs($user, 'sanctum')
            ->post("/api/deliverables/{$deliverable->id}/revisions", [
                'file' => $validFile,
                'notes' => 'v1 upload',
            ])
            ->assertCreated()
            ->assertJsonPath('version_number', 1);

        // External cloud URL -> 201
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/deliverables/{$deliverable->id}/revisions", [
                'external_url' => 'https://drive.google.com/example',
                'notes' => 'cloud backup',
            ])
            ->assertCreated()
            ->assertJsonPath('version_number', 2);
    }

    public function test_lecturer_is_forbidden_from_mutations_and_notifications_mark_read(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($lecturer, 'sanctum')
            ->postJson('/api/projects', ['title' => 'Blocked'])
            ->assertForbidden();

        $notification = Notification::create([
            'user_id' => $student->id,
            'type' => 'deliverable.uploaded',
            'title' => 'New Revision',
            'message' => 'A new revision was uploaded.',
        ]);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(1);

        $this->actingAs($student, 'sanctum')
            ->patchJson("/api/notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonStructure(['read_at']);
    }
}

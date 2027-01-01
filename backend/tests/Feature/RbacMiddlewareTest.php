<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'role:lecturer'])
            ->get('/_test/lecturer-only', fn () => response()->json(['ok' => true]));
    }

    public function test_student_is_forbidden_from_lecturer_route(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        Sanctum::actingAs($student);

        $this->getJson('/_test/lecturer-only')->assertStatus(403);
    }

    public function test_lecturer_can_access_lecturer_route(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        Sanctum::actingAs($lecturer);

        $this->getJson('/_test/lecturer-only')->assertOk();
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMember;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'lecturer') {
            return response()->json(
                Project::with(['members.user:id,name,email', 'deliverables'])->latest()->get()
            );
        }

        $projects = Project::where(function ($q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhereHas('members', fn ($m) => $m->where('user_id', $user->id));
        })
            ->with(['members.user:id,name,email', 'deliverables'])
            ->latest()
            ->get();

        return response()->json($projects);
    }

    public function store(Request $request)
    {
        if ($request->user()->role === 'lecturer') {
            return response()->json(['message' => 'Lecturers have read-only access.'], 403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'course_code' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $project = Project::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'course_code' => $validated['course_code'] ?? null,
            'created_by' => $request->user()->id,
            'status' => $validated['status'] ?? 'active',
        ]);

        ProjectMember::firstOrCreate(
            ['project_id' => $project->id, 'user_id' => $request->user()->id],
            ['member_role' => 'leader']
        );

        return response()->json($project->load('members'), 201);
    }

    public function addMember(Request $request, Project $project)
    {
        if ($request->user()->role === 'lecturer') {
            return response()->json(['message' => 'Lecturers have read-only access.'], 403);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'member_role' => ['nullable', 'in:leader,member,lecturer'],
        ]);

        $member = ProjectMember::firstOrCreate(
            ['project_id' => $project->id, 'user_id' => $validated['user_id']],
            ['member_role' => $validated['member_role'] ?? 'member']
        );

        return response()->json($member->load('user:id,name,email'), 201);
    }
}

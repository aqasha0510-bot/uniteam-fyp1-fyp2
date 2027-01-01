<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deliverable;
use App\Models\Project;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class DeliverableController extends Controller
{
    public function index(Project $project)
    {
        return response()->json(
            $project->deliverables()->with('revisions.uploader:id,name,email')->latest()->get()
        );
    }

    public function store(Request $request)
    {
        if ($request->user()->role === 'lecturer') {
            return response()->json(['message' => 'Lecturers have read-only access.'], 403);
        }

        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'],
        ]);

        $deliverable = Deliverable::create($validated);

        return response()->json($deliverable, 201);
    }

    public function storeRevision(Request $request, Deliverable $deliverable, ActivityLogger $activityLogger)
    {
        if ($request->user()->role === 'lecturer') {
            return response()->json(['message' => 'Lecturers have read-only access.'], 403);
        }

        $validated = $request->validate([
            'file' => ['nullable', 'file', 'max:10240'], // 10 MB cap
            'external_url' => ['nullable', 'url', 'max:2048'],
            'notes' => ['nullable', 'string'],
        ]);

        if (! $request->hasFile('file') && empty($validated['external_url'])) {
            return response()->json([
                'message' => 'Provide either a file (max 10 MB) or an external cloud URL.',
            ], 422);
        }

        $filePath = null;
        $fileSizeBytes = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $file->store('deliverables', 'public');
            $fileSizeBytes = $file->getSize();
        }

        $nextVersion = ((int) $deliverable->revisions()->max('version_number')) + 1;

        $revision = $deliverable->revisions()->create([
            'uploaded_by' => $request->user()->id,
            'version_number' => $nextVersion,
            'file_path' => $filePath,
            'file_size_bytes' => $fileSizeBytes,
            'external_url' => $validated['external_url'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $activityLogger->log(
            $request->user()->id,
            'deliverable.revision_uploaded',
            "Uploaded revision v{$nextVersion} for deliverable #{$deliverable->id}",
            [
                'project_id' => $deliverable->project_id,
                'deliverable_id' => $deliverable->id,
                'revision_id' => $revision->id,
                'version_number' => $nextVersion,
                'has_file' => $filePath !== null,
                'has_external_url' => ! empty($validated['external_url']),
            ]
        );

        return response()->json($revision->load('uploader:id,name,email'), 201);
    }
}

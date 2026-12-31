<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::query()->latest();

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->integer('project_id'));
        }

        return response()->json([
            'data' => $query->paginate(50),
        ]);
    }

    public function blockedMutation()
    {
        return response()->json([
            'message' => 'Activity logs are immutable and cannot be modified or deleted.',
        ], 405);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $fillable = [
        'project_id',
        'task_id',
        'user_id',
        'action_type',
        'description',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Activity logs are append-only and cannot be updated.');
        });

        static::deleting(function () {
            throw new LogicException('Activity logs are append-only and cannot be deleted.');
        });
    }
}

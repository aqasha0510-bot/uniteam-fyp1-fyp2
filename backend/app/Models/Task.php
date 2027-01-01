<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = [
        'project_id',
        'title',
        'description',
        'priority',
        'difficulty',
        'due_at',
        'status',
        'acknowledged_at',
        'flag_comment',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'acknowledged_at' => 'datetime',
    ];

    public function assignees()
    {
        return $this->belongsToMany(User::class, 'task_assignees');
    }
}

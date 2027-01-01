<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliverableRevision extends Model
{
    protected $fillable = [
        'deliverable_id',
        'uploaded_by',
        'version_number',
        'file_path',
        'file_size_bytes',
        'external_url',
        'notes',
    ];

    public function deliverable(): BelongsTo
    {
        return $this->belongsTo(Deliverable::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

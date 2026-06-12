<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncRun extends Model
{
    protected $fillable = [
        'site_id', 'status', 'range_from', 'range_to', 'rows_synced',
        'message', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'range_from' => 'date',
        'range_to' => 'date',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}

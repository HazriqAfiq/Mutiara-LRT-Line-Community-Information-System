<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackReport extends Model
{
    protected $fillable = [
        'report_id',
        'title',
        'generated_by',
        'generated_by_name',
        'total_feedback',
        'resolved_feedback',
        'pending_feedback',
        'in_progress_feedback',
        'business_feedback_count',
        'resident_complaint_count',
        'resolution_rate',
        'snapshot_data',
        'notes',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'total_feedback' => 'integer',
            'resolved_feedback' => 'integer',
            'pending_feedback' => 'integer',
            'in_progress_feedback' => 'integer',
            'business_feedback_count' => 'integer',
            'resident_complaint_count' => 'integer',
            'resolution_rate' => 'integer',
            'snapshot_data' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}

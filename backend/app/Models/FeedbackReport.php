<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedbackReport extends Model
{
    protected $fillable = [
        'title',
        'notes',
        'total_feedback',
        'pending_feedback',
        'in_progress_feedback',
        'resolved_feedback',
        'business_feedback',
        'resident_complaints',
        'category_counts',
    ];

    protected $casts = [
        'category_counts' => 'array',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}

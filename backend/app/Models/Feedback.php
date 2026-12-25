<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feedback extends Model
{
    protected $table = 'feedback';

    protected $fillable = [
        'reference_number',
        'user_id',
        'title',
        'category',
        'feedback_type',
        'complaint_category',
        'business_name',
        'disruption_type',
        'location',
        'description',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(SupportingPhoto::class)->orderBy('id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(FeedbackResponse::class)->orderBy('created_at')->orderBy('id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(FeedbackStatusHistory::class)->orderBy('changed_at')->orderBy('id');
    }
}

<?php

namespace App\Models;

use Database\Factories\FeedbackFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feedback extends Model
{
    /** @use HasFactory<FeedbackFactory> */
    use HasFactory;

    public const STATUSES = ['pending', 'in_progress', 'resolved'];

    public const BUSINESS_CATEGORY = 'Business Access';

    /**
     * Options in the submission form, mapped to the broad category
     * used by the admin filter and the dashboard chart.
     */
    public const COMPLAINT_CATEGORIES = [
        'Construction Noise' => 'Construction Noise',
        'Dust & Air Quality' => 'Other',
        'Pedestrian Safety & Crossings' => 'Pedestrian Safety',
        'Traffic Disruption & Road Access' => 'Traffic Disruption',
        'Ground Vibration & Shaking' => 'Other',
        'General Resident Concern' => 'Other',
    ];

    public const DISRUPTION_TYPES = [
        'Customer Entrance Blocked / Inaccessible',
        'Delivery & Loading Bay Obstructed',
        'Severe Drop in Customer Foot Traffic',
        'Utility Disruption (Water / Power / Telecom)',
        'Structural Wall Vibration / Cracks in Commercial Shoplot',
        'Customer Parking Space Loss',
        'Other Business Operation Impact',
    ];

    protected $table = 'feedback';

    protected $fillable = [
        'feedback_type',
        'title',
        'category',
        'complaint_category',
        'business_name',
        'disruption_type',
        'location',
        'description',
        'attachment_path',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected static function booted(): void
    {
        // The id is unique, so two submissions at the same time cannot share a number.
        static::created(function (Feedback $feedback) {
            if (! $feedback->reference_number) {
                $feedback->reference_number = 'FB-'.str_pad((string) $feedback->id, 4, '0', STR_PAD_LEFT);
                $feedback->saveQuietly();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(FeedbackResponse::class)->oldest()->orderBy('id');
    }
}

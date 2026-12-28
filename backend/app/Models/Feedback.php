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

    /**
     * Accepted complaint categories, mapped to the broad category
     * used by the admin filter and the dashboard chart.
     */
    public const COMPLAINT_CATEGORIES = [
        'Construction Noise' => 'Construction Noise',
        'Dust & Air Quality' => 'Construction Noise',
        'Construction Dust & Air Quality' => 'Construction Noise',
        'Night Light Disturbance' => 'Construction Noise',
        'Ground Vibration & Shaking' => 'Construction Noise',
        'Road Access' => 'Road Access',
        'Road Surface & Potholes' => 'Road Access',
        'Pedestrian Safety' => 'Pedestrian Safety',
        'Pedestrian Safety & Crossings' => 'Pedestrian Safety',
        'Traffic Disruption' => 'Traffic Disruption',
        'Traffic Disruption & Road Access' => 'Traffic Disruption',
        'General Resident Concern' => 'Other',
        'Other' => 'Other',
    ];

    /** Options in the business disruption form. */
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

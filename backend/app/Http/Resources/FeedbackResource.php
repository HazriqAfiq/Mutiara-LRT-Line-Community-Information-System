<?php

namespace App\Http\Resources;

use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Field names match the Part A mock data so the React pages can stay the same.
 *
 * @mixin Feedback
 */
class FeedbackResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference_number' => $this->reference_number,
            'user_id' => $this->user_id,
            'feedbackType' => $this->feedback_type,
            'title' => $this->title,
            'category' => $this->category,
            'complaintCategory' => $this->complaint_category,
            'businessName' => $this->business_name,
            'disruptionType' => $this->disruption_type,
            'location' => $this->location,
            'description' => $this->description,
            'attachment_url' => $this->attachment_path
                ? Storage::disk('public')->url($this->attachment_path)
                : null,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'responses' => FeedbackResponseResource::collection($this->whenLoaded('responses')),
            // Loaded for admins only.
            'user' => $this->whenLoaded('user', fn () => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'role' => $this->user->role,
                'created_at' => $this->user->created_at,
                'feedback_count' => $this->user->feedback_count,
            ] : null),
        ];
    }
}

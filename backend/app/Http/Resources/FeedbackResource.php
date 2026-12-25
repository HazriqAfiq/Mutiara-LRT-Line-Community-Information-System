<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeedbackResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $photo = $this->relationLoaded('photos') ? $this->photos->first() : null;
        $attachmentUrl = $photo ? url('/api/supporting-photos/'.$photo->id) : null;

        return [
            'id' => $this->id,
            'feedbackId' => $this->id,
            'reference_number' => $this->reference_number,
            'user_id' => (int) $this->user_id,
            'userId' => (int) $this->user_id,
            'title' => $this->title,
            'category' => $this->category,
            'feedbackType' => $this->feedback_type,
            'feedback_type' => $this->feedback_type,
            'complaintCategory' => $this->complaint_category,
            'complaint_category' => $this->complaint_category,
            'businessName' => $this->business_name,
            'business_name' => $this->business_name,
            'disruptionType' => $this->disruption_type,
            'disruption_type' => $this->disruption_type,
            'location' => $this->location,
            'description' => $this->description,
            'attachment_url' => $attachmentUrl,
            'photo' => $photo ? [
                'id' => $photo->id,
                'original_name' => $photo->original_name,
                'mime_type' => $photo->mime_type,
                'file_size' => (int) $photo->file_size,
                'url' => $attachmentUrl,
            ] : null,
            'status' => $this->status,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'communityType' => $this->user->community_type,
                'role' => $this->user->role_slug,
            ]),
            'responses' => $this->whenLoaded('responses', fn () => FeedbackResponseResource::collection($this->responses)->resolve($request)),
            'status_histories' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories->map(fn ($h) => [
                'id' => $h->id,
                'from_status' => $h->from_status,
                'to_status' => $h->to_status,
                'changed_by' => $h->changed_by,
                'note' => $h->note,
                'changed_at' => $h->changed_at?->toISOString(),
            ])->values()->all()),
            'created_at' => $this->created_at?->toISOString(),
            'submittedDate' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

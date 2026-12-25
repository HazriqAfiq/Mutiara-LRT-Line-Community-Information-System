<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeedbackResponseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'responseId' => $this->id,
            'feedback_id' => (int) $this->feedback_id,
            'feedbackId' => (int) $this->feedback_id,
            'admin_id' => $this->admin_id ? (int) $this->admin_id : null,
            'responder_id' => $this->admin_id ? (int) $this->admin_id : null,
            'admin_name' => $this->admin_name,
            'message' => $this->message,
            'responseMessage' => $this->message,
            'action_taken' => $this->action_taken ?? '',
            'actionTaken' => $this->action_taken ?? '',
            'created_at' => $this->created_at?->toISOString(),
            'responseDate' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

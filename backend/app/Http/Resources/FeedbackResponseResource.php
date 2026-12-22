<?php

namespace App\Http\Resources;

use App\Models\FeedbackResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FeedbackResponse
 */
class FeedbackResponseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'feedback_id' => $this->feedback_id,
            'admin_id' => $this->admin_id,
            'admin_name' => $this->admin?->name,
            'message' => $this->message,
            'actionTaken' => $this->action_taken,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

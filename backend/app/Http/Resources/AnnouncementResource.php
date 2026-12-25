<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resolvedImageUrl = $this->image_path
            ? url('/api/announcements/'.$this->id.'/image').'?v='.($this->updated_at?->timestamp ?? 1)
            : $this->image_url;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'location' => $this->location,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),
            'status' => $this->status,
            'image_url' => $resolvedImageUrl,
            'has_uploaded_image' => (bool) $this->image_path,
            'phase' => $this->phase,
            'milestone' => $this->milestone,
            'progress_percentage' => $this->progress_percentage !== null ? (int) $this->progress_percentage : null,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

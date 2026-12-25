<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeedbackReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $snapshot = is_array($this->snapshot_data) ? $this->snapshot_data : [];

        return [
            'id' => $this->id,
            'reportId' => $this->report_id,
            'report_id' => $this->report_id,
            'title' => $this->title,
            'generatedDate' => $this->generated_at?->toISOString(),
            'generated_at' => $this->generated_at?->toISOString(),
            'generatedBy' => $this->generated_by_name,
            'totalFeedback' => (int) $this->total_feedback,
            'resolvedFeedback' => (int) $this->resolved_feedback,
            'pendingFeedback' => (int) $this->pending_feedback,
            'inProgressFeedback' => (int) $this->in_progress_feedback,
            'businessFeedbackCount' => (int) $this->business_feedback_count,
            'residentComplaintCount' => (int) $this->resident_complaint_count,
            'resolutionRate' => (int) $this->resolution_rate,
            'categoryCounts' => $snapshot['categoryCounts'] ?? [],
            'monthlyTrends' => $snapshot['monthlyTrends'] ?? [],
            'notes' => $this->notes,
        ];
    }
}

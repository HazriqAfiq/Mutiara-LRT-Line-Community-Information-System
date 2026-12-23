<?php

namespace App\Http\Resources;

use App\Models\FeedbackReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Field names match the FeedbackReport class in the UML and the report window in React.
 *
 * @mixin FeedbackReport
 */
class FeedbackReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reportId' => 'REP-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT),
            'title' => $this->title,
            'notes' => $this->notes,
            'generatedDate' => $this->created_at,
            'generatedBy' => $this->admin?->name ?? 'Administrator',
            'totalFeedback' => $this->total_feedback,
            'pendingFeedback' => $this->pending_feedback,
            'inProgressFeedback' => $this->in_progress_feedback,
            'resolvedFeedback' => $this->resolved_feedback,
            'businessFeedbackCount' => $this->business_feedback,
            'residentComplaintCount' => $this->resident_complaints,
            'resolutionRate' => $this->total_feedback > 0
                ? (int) round($this->resolved_feedback / $this->total_feedback * 100)
                : 0,
            'categoryCounts' => $this->category_counts,
        ];
    }
}

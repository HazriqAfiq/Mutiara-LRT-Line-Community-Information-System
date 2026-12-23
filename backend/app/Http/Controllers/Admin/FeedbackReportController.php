<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeedbackReportResource;
use App\Models\Feedback;
use App\Models\FeedbackReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Every route here is limited to admins in routes/api.php. */
class FeedbackReportController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return FeedbackReportResource::collection(FeedbackReport::with('admin')->latest('id')->get());
    }

    public function show(FeedbackReport $feedbackReport): FeedbackReportResource
    {
        return new FeedbackReportResource($feedbackReport);
    }

    /** The counts come from the database, never from the browser. */
    public function store(Request $request): FeedbackReportResource
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['required', 'string', 'max:2000'],
        ]);

        $feedback = Feedback::get(['status', 'feedback_type', 'category']);
        $statuses = $feedback->countBy('status');
        $types = $feedback->countBy('feedback_type');

        $report = new FeedbackReport([
            ...$data,
            'total_feedback' => $feedback->count(),
            'pending_feedback' => $statuses->get('pending', 0),
            'in_progress_feedback' => $statuses->get('in_progress', 0),
            'resolved_feedback' => $statuses->get('resolved', 0),
            'business_feedback' => $types->get('business', 0),
            'resident_complaints' => $types->get('complaint', 0),
            'category_counts' => $feedback->countBy('category')->all(),
        ]);
        $report->admin()->associate($request->user());
        $report->save();

        return new FeedbackReportResource($report);
    }
}

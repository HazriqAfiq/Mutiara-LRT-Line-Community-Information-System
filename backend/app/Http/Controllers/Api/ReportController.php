<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeedbackReportResource;
use App\Models\Feedback;
use App\Models\FeedbackReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reports = FeedbackReport::orderByDesc('generated_at')->orderByDesc('id')->get();

        return response()->json(FeedbackReportResource::collection($reports)->resolve($request));
    }

    public function show(string $reportId): JsonResponse
    {
        $report = FeedbackReport::where('report_id', $reportId)
            ->orWhere('id', is_numeric($reportId) ? (int) $reportId : -1)
            ->first();

        if (! $report) {
            return response()->json(['message' => 'Feedback report not found.'], 404);
        }

        return response()->json(new FeedbackReportResource($report));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();

        $report = DB::transaction(function () use ($user, $validated) {
            $feedbackList = Feedback::orderBy('created_at')->get();
            $total = $feedbackList->count();
            $resolved = $feedbackList->where('status', 'resolved')->count();
            $inProgress = $feedbackList->where('status', 'in_progress')->count();
            $pending = $feedbackList->where('status', 'pending')->count();
            $businessCount = $feedbackList->where('feedback_type', 'business')->count();
            $residentCount = $feedbackList->where('feedback_type', '!=', 'business')->count();
            $resolutionRate = $total > 0 ? (int) round(($resolved / $total) * 100) : 0;

            $categoryCounts = [];
            foreach ($feedbackList as $item) {
                $cat = $item->category ?: 'Other';
                $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
            }

            $monthlyBuckets = [];
            foreach ($feedbackList as $item) {
                $myt = $item->created_at?->copy()->setTimezone('Asia/Kuala_Lumpur');
                if (! $myt) {
                    continue;
                }
                $key = $myt->format('Y-m');
                if (! isset($monthlyBuckets[$key])) {
                    $monthlyBuckets[$key] = [
                        'monthKey' => $key,
                        'month' => $myt->format('M Y'),
                        'total' => 0,
                        'resolved' => 0,
                    ];
                }
                $monthlyBuckets[$key]['total']++;
                if ($item->status === 'resolved') {
                    $monthlyBuckets[$key]['resolved']++;
                }
            }
            ksort($monthlyBuckets);

            $now = now()->utc();
            $record = FeedbackReport::create([
                'report_id' => 'TMP-'.Str::upper(Str::random(10)),
                'title' => $validated['title'] ?? 'LRT Mutiara Line Community Grievance Audit Snapshot',
                'generated_by' => $user?->id,
                'generated_by_name' => $user?->name ?? 'Administrator',
                'total_feedback' => $total,
                'resolved_feedback' => $resolved,
                'pending_feedback' => $pending,
                'in_progress_feedback' => $inProgress,
                'business_feedback_count' => $businessCount,
                'resident_complaint_count' => $residentCount,
                'resolution_rate' => $resolutionRate,
                'snapshot_data' => [
                    'categoryCounts' => $categoryCounts,
                    'monthlyTrends' => array_values($monthlyBuckets),
                ],
                'notes' => $validated['notes'] ?? 'Official periodic grievance and mitigation resolution summary report.',
                'generated_at' => $now,
            ]);

            $num = $record->id;
            $repCode = 'REP-'.str_pad((string) $num, 4, '0', STR_PAD_LEFT);
            while (FeedbackReport::where('report_id', $repCode)->where('id', '!=', $record->id)->exists()) {
                $num++;
                $repCode = 'REP-'.str_pad((string) $num, 4, '0', STR_PAD_LEFT);
            }

            $record->update([
                'report_id' => $repCode,
                'title' => $validated['title'] ?? "LRT Mutiara Line Community Feedback Milestone Audit #{$num}",
            ]);

            return $record->fresh();
        });

        return response()->json(new FeedbackReportResource($report), 201);
    }
}

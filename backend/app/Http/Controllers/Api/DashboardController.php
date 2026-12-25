<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\FeedbackResource;
use App\Models\Announcement;
use App\Models\Feedback;
use App\Models\RoadClosure;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function adminStats(Request $request): JsonResponse
    {
        $feedback = Feedback::with(['user.roleRecord', 'photos'])->orderByDesc('created_at')->orderByDesc('id')->get();
        $announcements = Announcement::orderByDesc('created_at')->orderByDesc('id')->get();

        $totalComplaints = $feedback->count();
        $pendingComplaints = $feedback->where('status', 'pending')->count();
        $inProgressComplaints = $feedback->where('status', 'in_progress')->count();
        $resolvedComplaints = $feedback->where('status', 'resolved')->count();
        $resolutionRate = $totalComplaints > 0 ? (int) round(($resolvedComplaints / $totalComplaints) * 100) : 0;

        $totalAnnouncements = $announcements->count();
        $publishedAnnouncements = $announcements->where('status', 'published')->count();
        $activeRoadClosures = RoadClosure::where('status', 'active')->count();
        $totalUsers = User::count();

        $complaintsByStatus = [
            ['name' => 'Pending', 'value' => $pendingComplaints, 'color' => '#F59E0B'],
            ['name' => 'In Progress', 'value' => $inProgressComplaints, 'color' => '#3B82F6'],
            ['name' => 'Resolved', 'value' => $resolvedComplaints, 'color' => '#10B981'],
        ];

        $categoryOrder = [
            'Construction Noise',
            'Road Access',
            'Pedestrian Safety',
            'Traffic Disruption',
            'Business Access',
            'Other',
        ];

        $categoryCountMap = array_fill_keys($categoryOrder, 0);
        foreach ($feedback as $item) {
            $cat = $item->category;
            $categoryCountMap[$cat] = ($categoryCountMap[$cat] ?? 0) + 1;
        }

        $complaintsByCategory = [];
        foreach ($categoryCountMap as $name => $count) {
            $complaintsByCategory[] = ['name' => $name, 'count' => $count];
        }

        // Monthly trend grouped in Malaysia time (Asia/Kuala_Lumpur)
        $monthlyBuckets = [];
        foreach ($feedback as $item) {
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
                    'pending' => 0,
                    'in_progress' => 0,
                    'resolved' => 0,
                ];
            }
            $monthlyBuckets[$key]['total']++;
            if (isset($monthlyBuckets[$key][$item->status])) {
                $monthlyBuckets[$key][$item->status]++;
            }
        }
        ksort($monthlyBuckets);
        $monthlyTrends = array_values($monthlyBuckets);

        $recentFeedback = FeedbackResource::collection($feedback->take(5)->values())->resolve($request);
        $recentAnnouncements = AnnouncementResource::collection($announcements->take(5)->values())->resolve($request);

        return response()->json([
            'totalComplaints' => $totalComplaints,
            'pendingComplaints' => $pendingComplaints,
            'inProgressComplaints' => $inProgressComplaints,
            'resolvedComplaints' => $resolvedComplaints,
            'resolutionRate' => $resolutionRate,
            'totalAnnouncements' => $totalAnnouncements,
            'publishedAnnouncements' => $publishedAnnouncements,
            'activeRoadClosures' => $activeRoadClosures,
            'totalUsers' => $totalUsers,
            'complaintsByStatus' => $complaintsByStatus,
            'complaintsByCategory' => $complaintsByCategory,
            'monthlyTrends' => $monthlyTrends,
            'recentFeedback' => $recentFeedback,
            'recentAnnouncements' => $recentAnnouncements,
        ]);
    }

    public function userStats(Request $request): JsonResponse
    {
        $myFeedback = Feedback::with(['photos', 'statusHistories'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'total' => $myFeedback->count(),
            'pending' => $myFeedback->where('status', 'pending')->count(),
            'inProgress' => $myFeedback->where('status', 'in_progress')->count(),
            'resolved' => $myFeedback->where('status', 'resolved')->count(),
            'recent' => FeedbackResource::collection($myFeedback->take(3)->values())->resolve($request),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeedbackRequest;
use App\Http\Requests\StoreFeedbackResponseRequest;
use App\Http\Resources\FeedbackResource;
use App\Http\Resources\FeedbackResponseResource;
use App\Models\Feedback;
use App\Models\FeedbackResponse;
use App\Models\FeedbackStatusHistory;
use App\Models\SupportingPhoto;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class FeedbackController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,in_progress,resolved'],
            'location' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $user = $request->user();
        $baseQuery = Feedback::with(['user.roleRecord', 'photos']);

        if (! $user->isAdmin() || $request->boolean('mine')) {
            $baseQuery->where('user_id', $user->id);
        }

        // Overall scope counts prior to search/filter when admin requests meta
        $overallCounts = null;
        if ($request->boolean('with_meta')) {
            $scopeRows = (clone $baseQuery)->selectRaw('status, COUNT(*) as agg')->groupBy('status')->pluck('agg', 'status');
            $pending = (int) ($scopeRows['pending'] ?? 0);
            $inProgress = (int) ($scopeRows['in_progress'] ?? 0);
            $resolved = (int) ($scopeRows['resolved'] ?? 0);
            $overallCounts = [
                'total' => $pending + $inProgress + $resolved,
                'pending' => $pending,
                'in_progress' => $inProgress,
                'resolved' => $resolved,
            ];
        }

        $query = clone $baseQuery;

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('business_name', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($location = trim((string) $request->query('location', ''))) {
            $query->where('location', 'like', "%{$location}%");
        }

        if ($dateFrom = $request->query('date_from')) {
            $fromUtc = Carbon::parse($dateFrom, 'Asia/Kuala_Lumpur')->startOfDay()->utc();
            $query->where('created_at', '>=', $fromUtc);
        }

        if ($dateTo = $request->query('date_to')) {
            $toUtc = Carbon::parse($dateTo, 'Asia/Kuala_Lumpur')->endOfDay()->utc();
            $query->where('created_at', '<=', $toUtc);
        }

        $items = $query->orderByDesc('created_at')->orderByDesc('id')->get();
        $resolvedItems = FeedbackResource::collection($items)->resolve($request);

        if ($request->boolean('with_meta')) {
            return response()->json([
                'data' => $resolvedItems,
                'meta' => $overallCounts,
            ]);
        }

        return response()->json($resolvedItems);
    }

    public function myFeedback(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:pending,in_progress,resolved'],
        ]);

        $query = Feedback::with(['photos', 'statusHistories'])
            ->where('user_id', $request->user()->id);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('complaint_category', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('business_name', 'like', "%{$search}%")
                    ->orWhere('disruption_type', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $items = $query->orderByDesc('created_at')->orderByDesc('id')->get();

        return response()->json(FeedbackResource::collection($items)->resolve($request));
    }

    public function show(Request $request, int|string $id): JsonResponse
    {
        $feedback = Feedback::with(['user.roleRecord', 'photos', 'responses', 'statusHistories'])->find($id);

        if (! $feedback) {
            return response()->json(['message' => 'Feedback record not found.'], 404);
        }

        $this->authorize('view', $feedback);

        return response()->json(new FeedbackResource($feedback));
    }

    public function store(StoreFeedbackRequest $request): JsonResponse
    {
        $submissionId = $request->validated('submissionId');

        if (! $submissionId) {
            return $this->saveFeedback($request);
        }

        // A retry after a lost connection has the same id, so return the report already saved.
        // The cache can be cleared, so a duplicate is unlikely but still possible.
        $key = "feedback-submission:{$request->user()->id}:{$submissionId}";

        return Cache::lock("{$key}:lock", 60)->block(15, function () use ($request, $key) {
            $saved = $request->user()->feedback()->find(Cache::get($key));

            if ($saved) {
                return response()->json(new FeedbackResource(
                    $saved->load(['user.roleRecord', 'photos', 'responses', 'statusHistories'])
                ));
            }

            $response = $this->saveFeedback($request);
            Cache::put($key, $response->getData()->id, now()->addDay());

            return $response;
        });
    }

    private function saveFeedback(StoreFeedbackRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $businessName = $validated['businessName'] ?? $validated['business_name'] ?? null;
        $disruptionType = $validated['disruptionType'] ?? $validated['disruption_type'] ?? null;
        $complaintCategory = $validated['complaintCategory'] ?? $validated['complaint_category'] ?? null;
        $requestedType = $validated['feedbackType'] ?? $validated['feedback_type'] ?? 'complaint';

        $isBusiness = $requestedType === 'business';
        $feedbackType = $isBusiness ? 'business' : 'complaint';

        if ($isBusiness) {
            $canonicalCategory = 'Business Access';
            $complaintCategory = null;
        } else {
            $rawCategory = $complaintCategory ?: ($validated['category'] ?? 'Other');
            $canonicalCategory = Feedback::COMPLAINT_CATEGORIES[$rawCategory] ?? 'Other';
            $complaintCategory = $rawCategory;
        }

        $uploadedFile = $request->file('attachment');
        $storedPath = $uploadedFile ? $this->storePhoto($uploadedFile) : null;

        try {
            $feedback = DB::transaction(function () use (
                $user,
                $validated,
                $feedbackType,
                $isBusiness,
                $canonicalCategory,
                $complaintCategory,
                $businessName,
                $disruptionType,
                $uploadedFile,
                $storedPath
            ) {
                $now = now()->utc();
                $record = Feedback::create([
                    'reference_number' => 'TMP-'.Str::upper(Str::random(10)),
                    'user_id' => $user->id,
                    'title' => trim($validated['title']),
                    'category' => $canonicalCategory,
                    'feedback_type' => $feedbackType,
                    'complaint_category' => $complaintCategory,
                    'business_name' => $isBusiness && $businessName ? trim((string) $businessName) : null,
                    'disruption_type' => $isBusiness && $disruptionType ? trim((string) $disruptionType) : null,
                    'location' => trim($validated['location']),
                    'description' => trim($validated['description']),
                    'status' => 'pending',
                ]);

                $candidateNum = $record->id;
                $referenceNumber = 'FB-'.str_pad((string) $candidateNum, 4, '0', STR_PAD_LEFT);
                while (Feedback::where('reference_number', $referenceNumber)->where('id', '!=', $record->id)->exists()) {
                    $candidateNum++;
                    $referenceNumber = 'FB-'.str_pad((string) $candidateNum, 4, '0', STR_PAD_LEFT);
                }

                $record->update(['reference_number' => $referenceNumber]);

                FeedbackStatusHistory::create([
                    'feedback_id' => $record->id,
                    'from_status' => null,
                    'to_status' => 'pending',
                    'changed_by' => $user->id,
                    'note' => 'Feedback ticket submitted.',
                    'changed_at' => $now,
                ]);

                if ($uploadedFile && $storedPath) {
                    SupportingPhoto::create([
                        'feedback_id' => $record->id,
                        'disk' => 'local',
                        'file_path' => $storedPath,
                        'original_name' => $uploadedFile->getClientOriginalName(),
                        'mime_type' => $uploadedFile->getMimeType() ?: 'image/jpeg',
                        'file_size' => $uploadedFile->getSize() ?: 0,
                    ]);
                }

                return $record->fresh(['user.roleRecord', 'photos', 'responses', 'statusHistories']);
            });
        } catch (Throwable $e) {
            if ($storedPath && Storage::disk('local')->exists($storedPath)) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }

        return response()->json(new FeedbackResource($feedback), 201);
    }

    /** A failed write returns false, but an unavailable folder throws an exception. */
    private function storePhoto(UploadedFile $photo): string
    {
        try {
            $path = $photo->store('feedback_photos', 'local');
        } catch (Throwable $e) {
            report($e);
            $path = false;
        }

        if ($path === false) {
            $message = 'We could not save your photo, so your feedback was not sent. Try again, or remove the photo and send it without one.';

            throw new HttpResponseException(response()->json([
                'message' => $message,
                'errors' => ['attachment' => [$message]],
            ], 503));
        }

        return $path;
    }

    public function updateStatus(Request $request, int|string $id): JsonResponse
    {
        $feedback = Feedback::find($id);

        if (! $feedback) {
            return response()->json(['message' => 'Feedback record not found.'], 404);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_progress,resolved'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $validated['status'];

        DB::transaction(function () use ($feedback, $newStatus, $validated, $request) {
            $oldStatus = $feedback->status;
            if ($oldStatus !== $newStatus) {
                $feedback->update(['status' => $newStatus]);

                FeedbackStatusHistory::create([
                    'feedback_id' => $feedback->id,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'changed_by' => $request->user()?->id,
                    'note' => $validated['note'] ?? "Status updated to {$newStatus}.",
                    'changed_at' => now()->utc(),
                ]);
            }
        });

        return response()->json(new FeedbackResource($feedback->fresh(['user.roleRecord', 'photos', 'responses', 'statusHistories'])));
    }

    public function responses(Request $request, int|string $id): JsonResponse
    {
        $feedback = Feedback::find($id);

        if (! $feedback) {
            return response()->json(['message' => 'Feedback record not found.'], 404);
        }

        $this->authorize('view', $feedback);

        return response()->json(FeedbackResponseResource::collection($feedback->responses()->get())->resolve($request));
    }

    public function addResponse(StoreFeedbackResponseRequest $request, int|string $id): JsonResponse
    {
        $feedback = Feedback::find($id);

        if (! $feedback) {
            return response()->json(['message' => 'Feedback record not found.'], 404);
        }

        $validated = $request->validated();
        $admin = $request->user();
        $actionTaken = $validated['actionTaken'] ?? $validated['action_taken'] ?? '';
        $newStatus = $validated['status'] ?? null;

        $result = DB::transaction(function () use ($feedback, $admin, $validated, $actionTaken, $newStatus) {
            $now = now()->utc();

            $response = FeedbackResponse::create([
                'feedback_id' => $feedback->id,
                'admin_id' => $admin->id,
                'admin_name' => $admin->name,
                'message' => trim($validated['message']),
                'action_taken' => trim((string) $actionTaken),
            ]);

            if ($newStatus !== null && $newStatus !== $feedback->status) {
                $oldStatus = $feedback->status;
                $feedback->update(['status' => $newStatus]);

                FeedbackStatusHistory::create([
                    'feedback_id' => $feedback->id,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'changed_by' => $admin->id,
                    'note' => trim((string) $actionTaken) !== ''
                        ? trim((string) $actionTaken)
                        : "Status updated alongside liaison response to {$newStatus}.",
                    'changed_at' => $now,
                ]);
            } else {
                $feedback->touch();
            }

            return [
                'response' => $response,
                'feedback' => $feedback->fresh(['user.roleRecord', 'photos', 'responses', 'statusHistories']),
            ];
        });

        return response()->json([
            'response' => (new FeedbackResponseResource($result['response']))->resolve($request),
            'feedback' => (new FeedbackResource($result['feedback']))->resolve($request),
        ], 201);
    }

    public function updateResponse(Request $request, int|string $responseId): JsonResponse
    {
        $response = FeedbackResponse::find($responseId);

        if (! $response) {
            return response()->json(['message' => 'Response record not found.'], 404);
        }

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
            'responseMessage' => ['nullable', 'string', 'max:5000'],
            'actionTaken' => ['nullable', 'string', 'max:1000'],
            'action_taken' => ['nullable', 'string', 'max:1000'],
        ]);

        $newMsg = trim((string) ($validated['message'] ?? $validated['responseMessage'] ?? $response->message));
        if ($newMsg === '') {
            return response()->json(['message' => 'Response message cannot be empty.'], 422);
        }

        $newAction = $validated['actionTaken'] ?? $validated['action_taken'] ?? $response->action_taken ?? '';

        $response->update([
            'message' => $newMsg,
            'action_taken' => trim((string) $newAction),
        ]);

        return response()->json(new FeedbackResponseResource($response->fresh()));
    }

    public function servePhoto(int|string $photoId): BinaryFileResponse|JsonResponse
    {
        $photo = SupportingPhoto::with('feedback')->find($photoId);

        if (! $photo) {
            return response()->json(['message' => 'Photo not found.'], 404);
        }

        $this->authorize('view', $photo);

        $disk = $photo->disk ?: 'local';
        if (! Storage::disk($disk)->exists($photo->file_path)) {
            return response()->json(['message' => 'Photo file missing from storage.'], 404);
        }

        $fullPath = Storage::disk($disk)->path($photo->file_path);

        return response()->file($fullPath, [
            'Content-Type' => $photo->mime_type,
            // Keeps the photo out of the browser cache for the next account
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

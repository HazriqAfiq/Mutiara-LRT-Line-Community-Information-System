<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedbackRequest;
use App\Http\Resources\FeedbackResource;
use App\Http\Resources\FeedbackResponseResource;
use App\Models\Feedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class FeedbackController extends Controller
{
    /** CB05: the signed-in user's own submissions, newest first. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return FeedbackResource::collection(
            $request->user()->feedback()->latest()->latest('id')->get()
        );
    }

    /** CB01 to CB04: submit a complaint or a business disruption report. */
    public function store(StoreFeedbackRequest $request): JsonResponse
    {
        $path = $request->file('photo')?->store('feedback-photos', 'public');

        try {
            $feedback = DB::transaction(fn () => $request->user()->feedback()->create([
                ...$request->feedbackData(),
                'attachment_path' => $path,
            ]));
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        return (new FeedbackResource($feedback))->response()->setStatusCode(201);
    }

    /** CB06 and CB07: one submission with its status and official responses. */
    public function show(Request $request, Feedback $feedback): FeedbackResource
    {
        Gate::authorize('view', $feedback);

        $feedback->load('responses.admin');

        if ($request->user()->isAdmin()) {
            $feedback->load(['user' => fn ($query) => $query->withCount('feedback')]);
        }

        return new FeedbackResource($feedback);
    }

    /** CB07: official responses only, oldest first. */
    public function responses(Feedback $feedback): AnonymousResourceCollection
    {
        Gate::authorize('view', $feedback);

        return FeedbackResponseResource::collection($feedback->responses()->with('admin')->get());
    }
}

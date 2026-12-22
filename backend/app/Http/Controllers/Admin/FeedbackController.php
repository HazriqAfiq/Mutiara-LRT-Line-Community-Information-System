<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeedbackResource;
use App\Http\Resources\FeedbackResponseResource;
use App\Models\Feedback;
use App\Models\FeedbackResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Every route here is limited to admins in routes/api.php. */
class FeedbackController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return FeedbackResource::collection(
            Feedback::with('user')->latest()->latest('id')->get()
        );
    }

    public function updateStatus(Request $request, Feedback $feedback): FeedbackResource
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Feedback::STATUSES)],
        ]);

        $feedback->status = $data['status'];
        $feedback->save();

        return new FeedbackResource($feedback);
    }

    public function storeResponse(Request $request, Feedback $feedback): JsonResponse
    {
        $response = $feedback->responses()->make($this->responseData($request));
        $response->admin()->associate($request->user());
        $response->save();

        return (new FeedbackResponseResource($response))->response()->setStatusCode(201);
    }

    public function updateResponse(Request $request, FeedbackResponse $feedbackResponse): FeedbackResponseResource
    {
        $feedbackResponse->update($this->responseData($request));

        return new FeedbackResponseResource($feedbackResponse->load('admin'));
    }

    /**
     * @return array<string, string|null>
     */
    private function responseData(Request $request): array
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
            'actionTaken' => ['nullable', 'string', 'max:500'],
        ]);

        return [
            'message' => $data['message'],
            'action_taken' => $data['actionTaken'] ?? null,
        ];
    }
}

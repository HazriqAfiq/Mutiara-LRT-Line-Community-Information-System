<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Anyone can read published announcements. Only admins see drafts or make changes. */
class AnnouncementController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return JsonResource::collection(
            Announcement::query()
                ->when(! $this->isAdmin($request), fn ($query) => $query->where('status', 'published'))
                ->latest()
                ->latest('id')
                ->get()
        );
    }

    public function show(Request $request, Announcement $announcement): JsonResource
    {
        abort_unless($announcement->status === 'published' || $this->isAdmin($request), 404);

        return new JsonResource($announcement);
    }

    public function store(Request $request): JsonResource
    {
        return new JsonResource(Announcement::create($this->announcementData($request)));
    }

    public function update(Request $request, Announcement $announcement): JsonResource
    {
        $announcement->update($this->announcementData($request));

        return new JsonResource($announcement);
    }

    public function destroy(Announcement $announcement): Response
    {
        $announcement->delete();

        return response()->noContent();
    }

    /** The read routes are public, so the token is only checked when there is one. */
    private function isAdmin(Request $request): bool
    {
        return (bool) $request->user('sanctum')?->isAdmin();
    }

    /**
     * @return array<string, string|null>
     */
    private function announcementData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(Announcement::CATEGORIES)],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'start_date' => ['present', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['present', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(Announcement::STATUSES)],
        ]);
    }
}

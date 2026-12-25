<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnnouncementRequest;
use App\Http\Requests\UpdateAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $isAdmin = (bool) $user?->isAdmin();

        $query = Announcement::query();

        if (! $isAdmin) {
            $query->where('status', 'published');
        } elseif ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        $items = $query->orderByDesc('created_at')->orderByDesc('id')->get();

        return response()->json(AnnouncementResource::collection($items)->resolve($request));
    }

    public function show(Request $request, int|string $id): JsonResponse
    {
        $announcement = Announcement::find($id);

        if (! $announcement) {
            return response()->json(['message' => 'Announcement not found.'], 404);
        }

        $user = $request->user('sanctum');
        $isAdmin = (bool) $user?->isAdmin();

        if (! $isAdmin && $announcement->status !== 'published') {
            return response()->json(['message' => 'Announcement not found.'], 404);
        }

        return response()->json(new AnnouncementResource($announcement));
    }

    public function store(StoreAnnouncementRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $storedPath = null;

        if ($request->hasFile('image')) {
            $storedPath = $request->file('image')->store('announcement_images', 'local');
        }

        try {
            $announcement = Announcement::create([
                'title' => trim($validated['title']),
                'description' => trim($validated['description']),
                'category' => $validated['category'],
                'location' => trim($validated['location']),
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'status' => $validated['status'] ?? 'published',
                'image_url' => $storedPath ? null : ($validated['image_url'] ?? null),
                'image_disk' => $storedPath ? 'local' : null,
                'image_path' => $storedPath,
                'phase' => $validated['category'] === 'Construction Progress' ? ($validated['phase'] ?? null) : null,
                'milestone' => $validated['category'] === 'Construction Progress' ? ($validated['milestone'] ?? null) : null,
                'progress_percentage' => $validated['category'] === 'Construction Progress'
                    ? ($validated['progress_percentage'] ?? null)
                    : null,
                'created_by' => $request->user()?->id,
            ]);
        } catch (Throwable $e) {
            if ($storedPath && Storage::disk('local')->exists($storedPath)) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }

        return response()->json(new AnnouncementResource($announcement), 201);
    }

    public function update(UpdateAnnouncementRequest $request, int|string $id): JsonResponse
    {
        $announcement = Announcement::find($id);

        if (! $announcement) {
            return response()->json(['message' => 'Announcement not found.'], 404);
        }

        $validated = $request->validated();
        unset($validated['image'], $validated['remove_image']);

        $category = $validated['category'] ?? $announcement->category;
        if ($category !== 'Construction Progress') {
            $validated['phase'] = null;
            $validated['milestone'] = null;
            $validated['progress_percentage'] = null;
        }

        $oldDisk = $announcement->image_disk ?: 'local';
        $oldPath = $announcement->image_path;
        $newPath = null;

        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('announcement_images', 'local');
            $validated['image_disk'] = 'local';
            $validated['image_path'] = $newPath;
            $validated['image_url'] = null;
        } elseif ($request->boolean('remove_image')) {
            $validated['image_disk'] = null;
            $validated['image_path'] = null;
            $validated['image_url'] = null;
        }

        try {
            $announcement->update($validated);
        } catch (Throwable $e) {
            if ($newPath && Storage::disk('local')->exists($newPath)) {
                Storage::disk('local')->delete($newPath);
            }
            throw $e;
        }

        if (($newPath !== null || $request->boolean('remove_image')) && $oldPath && Storage::disk($oldDisk)->exists($oldPath)) {
            Storage::disk($oldDisk)->delete($oldPath);
        }

        return response()->json(new AnnouncementResource($announcement->fresh()));
    }

    public function destroy(int|string $id): JsonResponse
    {
        $announcement = Announcement::find($id);

        if (! $announcement) {
            return response()->json(['message' => 'Announcement not found.'], 404);
        }

        $disk = $announcement->image_disk ?: 'local';
        $path = $announcement->image_path;

        $announcement->delete();

        if ($path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }

        return response()->json(['message' => 'Announcement deleted successfully.']);
    }

    public function serveImage(Request $request, int|string $id): BinaryFileResponse|JsonResponse
    {
        $announcement = Announcement::find($id);

        if (! $announcement || ! $announcement->image_path) {
            return response()->json(['message' => 'Announcement image not found.'], 404);
        }

        $user = $request->user('sanctum');
        $isAdmin = (bool) $user?->isAdmin();

        if (! $isAdmin && $announcement->status !== 'published') {
            return response()->json(['message' => 'Announcement image not found.'], 404);
        }

        $disk = $announcement->image_disk ?: 'local';
        if (! Storage::disk($disk)->exists($announcement->image_path)) {
            return response()->json(['message' => 'Image file is unavailable on storage disk.'], 404);
        }

        $fullPath = Storage::disk($disk)->path($announcement->image_path);

        return response()->file($fullPath, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}

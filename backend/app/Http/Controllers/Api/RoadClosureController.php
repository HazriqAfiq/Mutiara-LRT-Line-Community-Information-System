<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoadClosureRequest;
use App\Http\Requests\UpdateRoadClosureRequest;
use App\Http\Resources\RoadClosureResource;
use App\Models\RoadClosure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoadClosureController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = RoadClosure::query();

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('road_name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('alternative_route', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($location = trim((string) $request->query('location', ''))) {
            $query->where('location', 'like', "%{$location}%");
        }

        $closures = $query
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'scheduled' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json(RoadClosureResource::collection($closures)->resolve($request));
    }

    public function show(int|string $id): JsonResponse
    {
        $closure = RoadClosure::find($id);

        if (! $closure) {
            return response()->json(['message' => 'Road closure not found.'], 404);
        }

        return response()->json(new RoadClosureResource($closure));
    }

    public function store(StoreRoadClosureRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $closure = RoadClosure::create([
            'title' => trim($validated['title']),
            'road_name' => trim($validated['road_name']),
            'location' => trim($validated['location']),
            'latitude' => array_key_exists('latitude', $validated) && $validated['latitude'] !== null
                ? (float) $validated['latitude']
                : null,
            'longitude' => array_key_exists('longitude', $validated) && $validated['longitude'] !== null
                ? (float) $validated['longitude']
                : null,
            'description' => trim($validated['description']),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'alternative_route' => isset($validated['alternative_route']) ? trim((string) $validated['alternative_route']) : null,
            'pedestrian_access' => isset($validated['pedestrian_access']) && trim((string) $validated['pedestrian_access']) !== ''
                ? trim((string) $validated['pedestrian_access'])
                : 'Designated pedestrian walkway remains operational.',
            'status' => $validated['status'] ?? 'scheduled',
            'created_by' => $request->user()?->id,
        ]);

        return response()->json(new RoadClosureResource($closure), 201);
    }

    public function update(UpdateRoadClosureRequest $request, int|string $id): JsonResponse
    {
        $closure = RoadClosure::find($id);

        if (! $closure) {
            return response()->json(['message' => 'Road closure not found.'], 404);
        }

        $validated = $request->validated();
        if (array_key_exists('latitude', $validated)) {
            $validated['latitude'] = $validated['latitude'] !== null ? (float) $validated['latitude'] : null;
        }
        if (array_key_exists('longitude', $validated)) {
            $validated['longitude'] = $validated['longitude'] !== null ? (float) $validated['longitude'] : null;
        }

        $closure->update($validated);

        return response()->json(new RoadClosureResource($closure->fresh()));
    }

    public function destroy(int|string $id): JsonResponse
    {
        $closure = RoadClosure::find($id);

        if (! $closure) {
            return response()->json(['message' => 'Road closure not found.'], 404);
        }

        $closure->delete();

        return response()->json(['message' => 'Road closure deleted successfully.']);
    }
}

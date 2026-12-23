<?php

namespace App\Http\Controllers;

use App\Models\RoadClosure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Anyone can read road closures. Only admins can make changes. */
class RoadClosureController extends Controller
{
    /** Active closures first, then scheduled, then completed. */
    public function index(): AnonymousResourceCollection
    {
        return JsonResource::collection(
            RoadClosure::orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'scheduled' THEN 1 ELSE 2 END")
                ->latest('id')
                ->get()
        );
    }

    public function show(RoadClosure $roadClosure): JsonResource
    {
        return new JsonResource($roadClosure);
    }

    public function store(Request $request): JsonResource
    {
        return new JsonResource(RoadClosure::create($this->closureData($request)));
    }

    public function update(Request $request, RoadClosure $roadClosure): JsonResource
    {
        $roadClosure->update($this->closureData($request));

        return new JsonResource($roadClosure);
    }

    public function destroy(RoadClosure $roadClosure): Response
    {
        $roadClosure->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function closureData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'road_name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'max:5000'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'alternative_route' => ['nullable', 'string', 'max:2000'],
            'pedestrian_access' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(RoadClosure::STATUSES)],
        ]);

        // The form leaves out empty coordinates, so clear the saved ones.
        return $data + ['latitude' => null, 'longitude' => null];
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConstructionZoneResource;
use App\Http\Resources\StationResource;
use App\Models\ConstructionZone;
use App\Models\RoadClosure;
use App\Models\RoutePoint;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function stations(Request $request): JsonResponse
    {
        $stations = Station::orderBy('sort_order')->get();

        return response()->json(StationResource::collection($stations)->resolve($request));
    }

    public function constructionZones(Request $request): JsonResponse
    {
        $zones = ConstructionZone::orderBy('code')->get();

        return response()->json(ConstructionZoneResource::collection($zones)->resolve($request));
    }

    public function locations(Request $request): JsonResponse
    {
        $stations = StationResource::collection(Station::orderBy('sort_order')->get())->resolve($request);
        $zones = ConstructionZoneResource::collection(ConstructionZone::orderBy('code')->get())->resolve($request);

        $closures = RoadClosure::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', 0)
            ->where('longitude', '!=', 0)
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'scheduled' THEN 1 WHEN 'completed' THEN 2 ELSE 3 END")
            ->get()
            ->map(function (RoadClosure $closure) {
                return [
                    'id' => 'rc-'.$closure->id,
                    'road_closure_id' => $closure->id,
                    'type' => 'road_closure',
                    'name' => $closure->title ?: $closure->road_name,
                    'road_name' => $closure->road_name,
                    'location' => $closure->location,
                    'latitude' => (float) $closure->latitude,
                    'longitude' => (float) $closure->longitude,
                    'description' => $closure->description,
                    'start_date' => $closure->start_date?->format('Y-m-d'),
                    'end_date' => $closure->end_date?->format('Y-m-d'),
                    'status' => $closure->status,
                    'alternative_route' => $closure->alternative_route,
                    'pedestrian_access' => $closure->pedestrian_access,
                ];
            })
            ->values()
            ->all();

        return response()->json([
            ...$stations,
            ...$zones,
            ...$closures,
        ]);
    }

    public function polyline(): JsonResponse
    {
        $coords = RoutePoint::orderBy('sequence_order')
            ->get(['latitude', 'longitude'])
            ->map(fn (RoutePoint $point) => [(float) $point->latitude, (float) $point->longitude])
            ->values();

        return response()->json($coords);
    }
}

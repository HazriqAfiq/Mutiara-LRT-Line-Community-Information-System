<?php

namespace App\Http\Controllers;

use App\Models\ConstructionZone;
use App\Models\RoutePoint;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/** Read-only map data. Road closures on the map come from RoadClosureController. */
class MapController extends Controller
{
    public function stations(): AnonymousResourceCollection
    {
        return JsonResource::collection(Station::orderBy('code')->get());
    }

    public function constructionZones(): AnonymousResourceCollection
    {
        return JsonResource::collection(ConstructionZone::orderBy('code')->get());
    }

    /** The line as [latitude, longitude] pairs, which is what the map library expects. */
    public function route(): JsonResponse
    {
        $points = RoutePoint::orderBy('position')->get();

        return response()->json([
            'data' => $points->map(fn (RoutePoint $point) => [$point->latitude, $point->longitude]),
        ]);
    }
}

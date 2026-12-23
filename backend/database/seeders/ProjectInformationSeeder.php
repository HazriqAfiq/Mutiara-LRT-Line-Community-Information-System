<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\ConstructionZone;
use App\Models\RoadClosure;
use App\Models\RoutePoint;
use App\Models\Station;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/** Announcements, road closures and map data, copied from the Part A mock data. */
class ProjectInformationSeeder extends Seeder
{
    public function run(): void
    {
        $this->seed(Announcement::class, 'announcements', 'title');
        $this->seed(RoadClosure::class, 'road_closures', 'title');
        $this->seed(Station::class, 'stations', 'code');
        $this->seed(ConstructionZone::class, 'construction_zones', 'code');
        $this->seed(RoutePoint::class, 'route_points', 'position');
    }

    /**
     * Running this again updates the sample rows instead of adding them twice.
     *
     * @param  class-string<Model>  $model
     */
    private function seed(string $model, string $file, string $key): void
    {
        foreach (File::json(database_path("seeders/data/$file.json")) as $row) {
            foreach (['created_at', 'updated_at'] as $date) {
                if (isset($row[$date])) {
                    $row[$date] = Carbon::parse($row[$date])->utc();
                }
            }

            $model::query()->where($key, $row[$key])->firstOrNew()->forceFill($row)->save();
        }
    }
}

<?php

namespace App\Models;

use Database\Factories\RoadClosureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoadClosure extends Model
{
    /** @use HasFactory<RoadClosureFactory> */
    use HasFactory;

    public const STATUSES = ['active', 'scheduled', 'completed'];

    protected $fillable = [
        'title',
        'road_name',
        'location',
        'latitude',
        'longitude',
        'description',
        'start_date',
        'end_date',
        'alternative_route',
        'pedestrian_access',
        'status',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
    ];
}

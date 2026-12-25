<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoadClosure extends Model
{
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
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

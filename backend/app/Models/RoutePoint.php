<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoutePoint extends Model
{
    protected $fillable = [
        'sequence_order',
        'latitude',
        'longitude',
        'label',
    ];

    protected function casts(): array
    {
        return [
            'sequence_order' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}

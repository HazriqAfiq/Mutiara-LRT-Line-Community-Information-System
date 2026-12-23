<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoutePoint extends Model
{
    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];
}

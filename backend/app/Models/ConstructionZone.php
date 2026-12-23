<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConstructionZone extends Model
{
    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];
}

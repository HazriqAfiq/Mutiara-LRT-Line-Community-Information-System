<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConstructionZone extends Model
{
    protected $fillable = [
        'code',
        'name',
        'zone',
        'location',
        'latitude',
        'longitude',
        'description',
        'period',
        'status',
        'contractor',
        'safety_notice',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConstructionZoneResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'construction_zone',
            'code' => $this->code,
            'name' => $this->name,
            'zone' => $this->zone,
            'location' => $this->location,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'description' => $this->description,
            'period' => $this->period,
            'status' => $this->status,
            'contractor' => $this->contractor,
            'safety_notice' => $this->safety_notice,
            'safetyNotice' => $this->safety_notice,
        ];
    }
}

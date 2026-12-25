<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'station',
            'code' => $this->code,
            'name' => $this->name,
            'zone' => $this->zone,
            'location' => $this->location,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'description' => $this->description,
            'status' => $this->status,
            'interchange' => $this->interchange,
            'sort_order' => (int) $this->sort_order,
        ];
    }
}

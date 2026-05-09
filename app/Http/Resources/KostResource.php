<?php

namespace App\Http\Resources;

use App\Http\Resources\FacilityResource;
use App\Http\Resources\OwnerResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'address' => $this->address,
            'city' => $this->city,
            'province' => $this->province,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'type' => $this->type,
            'facilities' => FacilityResource::collection($this->whenLoaded('facilities')),
            'owner' => OwnerResource::make($this->whenLoaded('owner')),
            'rooms' => $this->whenLoaded('rooms'),
            'distance' => $this->when(isset($this->distance), fn () => (float) $this->distance),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

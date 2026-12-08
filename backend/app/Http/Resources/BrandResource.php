<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
    'id' => $this->id,
    'name' => $this->name,
    'slug' => $this->slug,
    'description' => $this->description,
    'logo' => $this->logo,
    'status' => $this->status,
    'sort_order' => $this->sort_order,
    'meta_title' => $this->meta_title,
    'meta_description' => $this->meta_description,
    'deleted_at' => $this->deleted_at,
];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'image' => $this->image,
            'parent_id' => $this->parent_id,
            'sort_order' => $this->sort_order,
            'status' => $this->status,

            // Thông tin xóa mềm
            'deleted_at' => $this->deleted_at,
            'is_deleted' => $this->trashed(),

            // Chỉ trả quan hệ cha hoặc con nếu controller đã nạp quan hệ tương ứng.
            'parent' => new CategoryResource(
                $this->whenLoaded('parent')
            ),

            'children' => CategoryResource::collection(
                $this->whenLoaded('children')
            ),
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class AdminProductResource extends ProductResource
{
    // Bổ sung trạng thái, thứ tự và thông tin SEO mà API quản trị cần để sửa sản phẩm.
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'status' => $this->status,
            'sort_order' => $this->sort_order,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            // Thời điểm xóa mềm dùng để hiển thị trong thùng rác quản trị.
            'deleted_at' => $this->deleted_at,
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'integer', Rule::in([OrderStatus::Confirmed->value, OrderStatus::Shipping->value])],
        ];
    }
}

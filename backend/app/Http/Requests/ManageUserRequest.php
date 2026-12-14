<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManageUserRequest extends FormRequest
{
    public function rules(): array
    {
        $user = $this->route('user');
        $presence = $user ? ['sometimes', 'required'] : ['required'];

        $rules = [
            'name' => [...$presence, 'string', 'max:100'],
            'email' => [...$presence, 'email', 'max:150', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'required', 'boolean'],
        ];

        if (! $user) {
            $rules['password'] = ['required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/s', 'confirmed'];
        }

        return $rules;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['username', 'password', 'full_name', 'email', 'role', 'status', 'last_login'])]
#[Hidden(['password'])]
class Admin extends Authenticatable
{
    use HasApiTokens;

    const UPDATED_AT = null;   // bảng admins chỉ có created_at

    protected function casts(): array
    {
        return [
            'password'   => 'hashed',
            'status'     => 'integer',
            'last_login' => 'datetime',
        ];
    }
}

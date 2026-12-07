<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['full_name', 'email', 'password', 'phone', 'address', 'avatar', 'status'])]
#[Hidden(['password', 'reset_token'])]
class Member extends Authenticatable
{
    use HasApiTokens;   // có createToken(), tokens(), currentAccessToken()

    protected function casts(): array
    {
        return [
            'password'      => 'hashed',   // gán mật khẩu thường -> tự động băm
            'status'        => 'integer',
            'reset_expires' => 'datetime',
        ];
    }
}

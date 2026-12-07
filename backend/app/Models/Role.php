<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    // Tên vai trò phải khớp với dữ liệu ở bảng roles.
    public const MEMBER = 'member';

    public const ADMIN = 'admin';

    public const EDITOR = 'editor';

    public const SALES = 'sales';

    public const STAFF = [self::ADMIN, self::EDITOR, self::SALES];

    public $timestamps = false;

    protected $fillable = ['name'];
}

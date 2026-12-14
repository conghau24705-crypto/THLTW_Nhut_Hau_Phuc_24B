<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Lấy vai trò thông qua khóa ngoại role_id.
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // Các vai trò trong SQL tương ứng với nhóm route thành viên và quản trị.
    public static function rolesForAccountType(string $type): array
    {
        return match ($type) {
            'member' => [Role::MEMBER],
            'admin' => [...Role::STAFF, 'catalog-admin'],
            default => [],
        };
    }

    // Xác định nhóm route phù hợp với vai trò của tài khoản users.
    public function hasAccountType(string $type): bool
    {
        return in_array($this->role?->name, self::rolesForAccountType($type), true);
    }

    // Trả true khi tài khoản còn hoạt động.
    public function isActive(): bool
    {
        return (int) $this->status === 1;
    }
}

<?php

namespace App\Models;

final class CustomerAccount
{
    public static function owner(User|Member $account): array
    {
        $column = $account instanceof Member ? 'member_id' : 'user_id';

        return [$column => $account->getKey()];
    }

    public static function lock(User|Member $account): void
    {
        $current = $account->newQuery()->lockForUpdate()->findOrFail($account->getKey());
        abort_unless((int) $current->status === 1, 403, 'Tài khoản đã bị khóa.');
    }
}

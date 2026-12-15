<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cấp token quản lý danh mục cho Postman trên môi trường local.
Artisan::command('catalog:token', function () {
    if (! app()->isLocal() || ! in_array(DB::connection()->getConfig('host'), ['localhost', '127.0.0.1', '::1'], true)) {
        $this->error('This command requires a local application and a local database.');

        return 1;
    }

    $token = DB::transaction(function () {
        $role = 'catalog-admin';
        $email = 'catalog-admin@localhost';
        DB::table('roles')->insertOrIgnore(['name' => $role]);
        $roleId = DB::table('roles')->where('name', $role)->value('id');

        if (! User::query()->where('email', $email)->exists()) {
            DB::table('users')->insertOrIgnore([
                'role_id' => $roleId,
                'name' => 'Local catalog admin',
                'email' => $email,
                'password' => Hash::make(Str::password(40)),
                'status' => 1,
            ]);
        }

        $user = User::query()->where('email', $email)->firstOrFail();
        if ((int) $user->role_id !== (int) $roleId || (int) $user->status !== 1) {
            throw new RuntimeException('The local catalog account is disabled or has a different role.');
        }

        return $user->createToken('Local Postman', ['catalog:manage'], now()->addDay())->plainTextToken;
    });

    $this->line($token);

    return 0;
})->purpose('Issue a 24-hour token for local catalog API testing');

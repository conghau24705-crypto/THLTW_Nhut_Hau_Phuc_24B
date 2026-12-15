<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAdminProfileRequest;
use App\Http\Resources\AdminResource;

class AdminProfileController extends Controller
{
    public function update(UpdateAdminProfileRequest $request): AdminResource
    {
        $admin = $request->user();
        $admin->forceFill($request->validated())->save();

        return new AdminResource($admin);
    }
}

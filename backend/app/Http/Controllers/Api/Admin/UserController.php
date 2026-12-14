<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        // Nạp vai trò cùng danh sách và giới hạn mỗi trang tối đa 50 tài khoản.
        $users = User::with('role')
            ->orderByDesc('id')
            ->paginate(max(1, min($request->integer('per_page', 15), 50)));

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load('role'));
    }

    public function store(ManageUserRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Tài khoản mới mặc định có vai trò thành viên và trạng thái hoạt động.
        $user = DB::transaction(function () use ($data): User {
            $memberRole = Role::firstOrCreate(['name' => Role::MEMBER]);
            $user = (new User())->forceFill($data + [
                'role_id' => $memberRole->getKey(),
                'status' => 1,
            ]);
            $user->save();

            return $user->setRelation('role', $memberRole);
        });

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(ManageUserRequest $request, User $user): UserResource
    {
        $user = $this->updateAccount($user, $request->validated());

        return new UserResource($user->load('role'));
    }

    public function destroy(User $user): Response
    {
        // Khóa tài khoản để giữ các liên kết với đơn hàng và lịch sử.
        $this->updateAccount($user, ['status' => 0]);

        return response()->noContent();
    }

    private function updateAccount(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            // Khóa cùng bản ghi như luồng đăng nhập để đồng bộ cập nhật và cấp token.
            $user = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $user->forceFill($data);

            // Buộc đăng nhập lại bằng email mới, hoặc dừng mọi phiên khi tài khoản bị khóa.
            if ($user->isDirty('email') || ! $user->isActive()) {
                $user->tokens()->delete();
            }

            $user->save();

            return $user;
        });
    }
}

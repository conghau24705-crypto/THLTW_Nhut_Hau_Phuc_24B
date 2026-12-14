<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateMemberProfileRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MemberProfileController extends Controller
{
    /** Cập nhật hồ sơ của thành viên đang đăng nhập và tùy chọn lưu ảnh đại diện mới. */
    public function update(UpdateMemberProfileRequest $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();
        $data = $request->validated();
        unset($data['email']); // Email chỉ được gửi lại nguyên trạng, không cập nhật trong đợt này.
        $avatarPath = null;
        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('member-avatars', 'public');
            if ($avatarPath === false) {
                return response()->json(['message' => 'Không thể lưu ảnh đại diện.'], 500);
            }

            $data['avatar'] = $avatarPath;
        }

        // Nếu giao dịch ghi hồ sơ thất bại, dọn ảnh vừa tải lên.
        try {
            [$member, $oldAvatar] = DB::transaction(function () use ($member, $data): array {
                $member = Member::query()->lockForUpdate()->findOrFail($member->getKey());
                $oldAvatar = $member->avatar;

                // Dữ liệu đã được Form Request lọc. Đường dẫn ảnh do máy chủ tạo.
                $member->forceFill($data)->save();

                return [$member, $oldAvatar];
            });
        } catch (Throwable $exception) {
            if ($avatarPath !== null) {
                Storage::disk('public')->delete($avatarPath);
            }

            throw $exception;
        }

        // Chỉ xóa ảnh cũ do tính năng này lưu, không xóa URL hoặc đường dẫn ngoài thư mục ảnh thành viên.
        if ($avatarPath !== null && is_string($oldAvatar) && str_starts_with($oldAvatar, 'member-avatars/')) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return response()->json([
            'message' => 'Cập nhật hồ sơ thành công.',
            'member' => new MemberResource($member->refresh()),
        ]);
    }
}

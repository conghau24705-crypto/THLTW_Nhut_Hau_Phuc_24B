<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateManagedMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $members = Member::orderByDesc('id')
            ->paginate(max(1, min($request->integer('per_page', 15), 50)));

        return MemberResource::collection($members);
    }

    public function show(Member $member): MemberResource
    {
        return new MemberResource($member);
    }

    public function update(UpdateManagedMemberRequest $request, Member $member): MemberResource
    {
        try {
            $member = $this->saveAccount($member, $request->validated());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email này đã được đăng ký.']);
        }

        return new MemberResource($member);
    }

    public function updateStatus(Request $request, Member $member): MemberResource
    {
        $data = $request->validate(['status' => ['required', 'boolean']]);

        return new MemberResource($this->saveAccount($member, ['status' => (int) $data['status']]));
    }

    private function saveAccount(Member $member, array $data): Member
    {
        return DB::transaction(function () use ($member, $data): Member {
            // Dùng cùng khóa hàng với luồng đăng nhập để tuần tự hóa cấp và thu hồi token.
            $member = Member::query()->lockForUpdate()->findOrFail($member->getKey());
            $member->forceFill($data);

            if ($member->isDirty('email') || $member->status === 0) {
                $member->tokens()->delete();
            }

            $member->save();

            return $member;
        });
    }
}

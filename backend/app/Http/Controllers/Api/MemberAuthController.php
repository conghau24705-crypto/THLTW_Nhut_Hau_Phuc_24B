<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use Illuminate\Http\JsonResponse;

class MemberAuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $member = Member::unguarded(
            fn () => Member::create($request->validated())
        );

        $token = $member->createToken('member-token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng ký thành công.',
            'token' => $token,
            'token_type' => 'Bearer',
            'member' => new MemberResource($member->refresh()),
        ], 201);
    }
}
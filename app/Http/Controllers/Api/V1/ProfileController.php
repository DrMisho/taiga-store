<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function show(Request $request): UserResource
    {
        return UserResource::make($request->user());
    }

    public function update(UpdateProfileRequest $request): UserResource
    {
        $this->accounts->updateProfile($request->user(), $request->validated());

        return UserResource::make($request->user());
    }

    /**
     * The device making the change stays signed in; every other device is signed out.
     */
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->accounts->changePassword(
            $request->user(),
            $request->validated('password'),
            keepTokenId: $request->user()->currentAccessToken()->getKey(),
        );

        return response()->json(['message' => 'تم تغيير كلمة المرور.']);
    }
}

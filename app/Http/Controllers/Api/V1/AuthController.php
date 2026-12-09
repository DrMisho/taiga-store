<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Exceptions\BusinessException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Buyer authentication with Sanctum personal access tokens, one per device.
 * Only buyer accounts can obtain a token here (docs/07-MOBILE-API.md).
 */
class AuthController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $buyer = $this->accounts->register($request->safe()->except('device_name'), UserRole::Buyer);

        return $this->issueToken($buyer, $request->validated('device_name') ?? 'mobile', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $buyer = $this->accounts->authenticate(
            $request->validated('email'),
            $request->validated('password'),
            UserRole::Buyer,
        );

        return $this->issueToken($buyer, $request->validated('device_name'));
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->accounts->sendPasswordResetLink($request->validated('email'), UserRole::Buyer);

        // Same answer whether or not the address has an account.
        return response()->json([
            'message' => 'إذا كان البريد الإلكتروني مسجلًا لدينا فستصلك رسالة تتضمن رمز إعادة التعيين.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        if (! $this->accounts->resetPassword($request->validated(), UserRole::Buyer)) {
            throw BusinessException::invalid('رمز إعادة التعيين غير صالح أو منتهي الصلاحية.', [
                'token' => ['رمز إعادة التعيين غير صالح أو منتهي الصلاحية.'],
            ]);
        }

        return response()->json(['message' => 'تم تغيير كلمة المرور. يمكنك تسجيل الدخول الآن.']);
    }

    private function issueToken(User $buyer, string $deviceName, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => [
                'token' => $buyer->createToken($deviceName)->plainTextToken,
                'token_type' => 'Bearer',
                'user' => UserResource::make($buyer),
            ],
        ], $status);
    }
}

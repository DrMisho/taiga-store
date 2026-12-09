<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A business rule was violated. Thrown by services, so the same rule produces
 * the documented JSON error envelope for the API and a flashed error message
 * for the Blade portals without either layer duplicating the check.
 */
class BusinessException extends RuntimeException implements ShouldntReport
{
    /**
     * @param  array<string, mixed>  $errors
     */
    public function __construct(
        string $message,
        public readonly string $errorCode = 'CONFLICT',
        public readonly int $status = 409,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    public static function conflict(string $message, string $errorCode = 'CONFLICT', array $errors = []): self
    {
        return new self($message, $errorCode, 409, $errors);
    }

    public static function forbidden(string $message, string $errorCode = 'FORBIDDEN'): self
    {
        return new self($message, $errorCode, 403);
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    public static function invalid(string $message, array $errors = []): self
    {
        return new self($message, 'VALIDATION_FAILED', 422, $errors);
    }

    public static function invalidOrderTransition(string $message = 'لا يمكن تنفيذ هذا الإجراء على الطلب في حالته الحالية.'): self
    {
        return new self($message, 'INVALID_ORDER_TRANSITION', 409);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return new JsonResponse([
                'message' => $this->getMessage(),
                'code' => $this->errorCode,
                'errors' => (object) $this->errors,
            ], $this->status);
        }

        // Passwords are never flashed to the session, exactly as the framework
        // does for validation errors.
        return back()
            ->withInput($request->except(['password', 'password_confirmation', 'current_password']))
            ->with('error', $this->getMessage());
    }
}

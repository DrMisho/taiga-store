<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders every API failure in the documented envelope
 * `{message, code, errors}` (docs/07-MOBILE-API.md, section 7) and never
 * leaks internals such as SQL or stack traces.
 */
class ApiExceptionRenderer
{
    /** Stable machine codes and Arabic messages per HTTP status. */
    private const HTTP_ERRORS = [
        401 => ['UNAUTHENTICATED', 'يجب تسجيل الدخول أولًا.'],
        403 => ['FORBIDDEN', 'ليست لديك صلاحية لتنفيذ هذا الإجراء.'],
        404 => ['NOT_FOUND', 'العنصر المطلوب غير موجود.'],
        405 => ['METHOD_NOT_ALLOWED', 'طريقة الطلب غير مدعومة لهذا المسار.'],
        413 => ['PAYLOAD_TOO_LARGE', 'حجم الطلب أكبر من المسموح.'],
        419 => ['UNAUTHENTICATED', 'انتهت صلاحية الجلسة.'],
        429 => ['RATE_LIMITED', 'عدد الطلبات كبير جدًا. يرجى المحاولة بعد قليل.'],
        503 => ['SERVICE_UNAVAILABLE', 'الخدمة غير متاحة مؤقتًا.'],
    ];

    public function __invoke(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        if ($exception instanceof ValidationException) {
            return $this->respond(422, 'VALIDATION_FAILED', 'البيانات المرسلة غير صحيحة.', $exception->errors());
        }

        if ($exception instanceof AuthenticationException) {
            return $this->respond(401, ...self::HTTP_ERRORS[401]);
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            [$code, $message] = self::HTTP_ERRORS[$status] ?? ['HTTP_ERROR', 'تعذّر تنفيذ الطلب.'];

            return $this->respond($status, $code, $message, headers: $exception->getHeaders());
        }

        $response = $this->respond(500, 'SERVER_ERROR', 'حدث خطأ غير متوقع. يرجى المحاولة لاحقًا.');

        if (config('app.debug')) {
            $response->setData([...$response->getData(true), 'errors' => (object) [], 'debug' => [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]]);
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $errors
     * @param  array<string, mixed>  $headers
     */
    private function respond(int $status, string $code, string $message, array $errors = [], array $headers = []): JsonResponse
    {
        return new JsonResponse(
            ['message' => $message, 'code' => $code, 'errors' => (object) $errors],
            $status,
            $headers,
        );
    }
}

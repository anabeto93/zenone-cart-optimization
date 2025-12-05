<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\DTOs\ApiResponse;
use BadMethodCallException;
use Error;
use GuzzleHttp\Exception\ConnectException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Throwable;
use TypeError;

/**
 * Custom API exception handler for Laravel 12.x.
 *
 * Returns consistent JSON responses using ApiResponse DTO.
 * Never exposes sensitive information in production.
 */
class ApiExceptionHandler
{
    /**
     * Map of exception classes to handler methods.
     *
     * Order matters - more specific exceptions should come before generic ones.
     */
    public static array $handlers = [
        MethodNotAllowedHttpException::class => 'handleMethodNotAllowed',
        NotFoundHttpException::class => 'handleNotFound',
        ModelNotFoundException::class => 'handleNotFound',
        RouteNotFoundException::class => 'handleNotFound',
        TooManyRequestsHttpException::class => 'handleTooManyRequests',
        ValidationException::class => 'handleValidation',
        AuthenticationException::class => 'handleAuthentication',
        ConnectException::class => 'handleServerError',
        PDOException::class => 'handleServerError',
        QueryException::class => 'handleServerError',
        TransportException::class => 'handleServerError',
        TypeError::class => 'handleServerError',
        Error::class => 'handleServerError',
        BadMethodCallException::class => 'handleServerError',
        HttpException::class => 'handleHttpException',
    ];

    /**
     * Handle MethodNotAllowedHttpException (405).
     */
    public function handleMethodNotAllowed(MethodNotAllowedHttpException $e, Request $request): JsonResponse
    {
        return $this->jsonResponse(
            ApiResponse::fail('The specified method for this request is not allowed.', 405)
        );
    }

    /**
     * Handle not found exceptions (404).
     */
    public function handleNotFound(Throwable $e, Request $request): JsonResponse
    {
        $message = trim($e->getMessage()) !== ''
            ? $e->getMessage()
            : 'The requested resource was not found.';

        return $this->jsonResponse(ApiResponse::fail($message, 404));
    }

    /**
     * Handle TooManyRequestsHttpException (429).
     */
    public function handleTooManyRequests(TooManyRequestsHttpException $e, Request $request): JsonResponse
    {
        $message = trim($e->getMessage()) !== ''
            ? $e->getMessage()
            : 'Too many requests.';

        return $this->jsonResponse(ApiResponse::fail($message, 429));
    }

    /**
     * Handle server errors (500) - hides sensitive details.
     */
    public function handleServerError(Throwable $e, Request $request): JsonResponse
    {
        $response = ApiResponse::error(
            'Something went wrong on our end. We are working to fix this.',
            500
        );

        return $this->jsonResponse(
            $this->addDebugDataIfAllowed($response, $e)
        );
    }

    /**
     * Handle generic HTTP exceptions.
     */
    public function handleHttpException(HttpException $e, Request $request): JsonResponse
    {
        $statusCode = $e->getStatusCode();

        if ($statusCode === 403) {
            $message = trim($e->getMessage()) !== ''
                ? $e->getMessage()
                : 'Forbidden. You do not have permission to access this resource.';

            return $this->jsonResponse(
                $this->addDebugDataIfAllowed(ApiResponse::fail($message, 403), $e)
            );
        }

        if ($statusCode === 500) {
            return $this->handleServerError($e, $request);
        }

        $message = trim($e->getMessage()) !== ''
            ? $e->getMessage()
            : 'An error occurred.';

        return $this->jsonResponse(ApiResponse::fail($message, $statusCode));
    }

    /**
     * Handle ValidationException (422).
     */
    public function handleValidation(ValidationException $e, Request $request): JsonResponse
    {
        return $this->jsonResponse(
            ApiResponse::fail(
                'The given data was invalid.',
                422,
                $e->validator->errors()->toArray()
            )
        );
    }

    /**
     * Handle AuthenticationException (401).
     */
    public function handleAuthentication(AuthenticationException $e, Request $request): JsonResponse|RedirectResponse
    {
        if ($this->shouldReturnJson($request)) {
            return $this->jsonResponse(ApiResponse::fail('Unauthenticated.', 401));
        }

        // Try to redirect to login route for non-JSON requests
        try {
            $loginRoute = route('login');
            if ($loginRoute) {
                return redirect()->guest($e->redirectTo($request) ?? $loginRoute);
            }
        } catch (Throwable) {
            // No login route exists, fall through to JSON response
        }

        return $this->jsonResponse(ApiResponse::fail('Unauthenticated.', 401));
    }

    /**
     * Handle generic/fallback exceptions (500).
     */
    public function handleGeneric(Throwable $e, Request $request): JsonResponse
    {
        $message = trim($e->getMessage()) !== ''
            ? $e->getMessage()
            : 'Cannot process request at this time. Try again.';

        $response = ApiResponse::error($message, 500);

        return $this->jsonResponse(
            $this->addDebugDataIfAllowed($response, $e)
        );
    }

    /**
     * Determine if the request expects a JSON response.
     */
    public function shouldReturnJson(Request $request): bool
    {
        return $request->wantsJson() || $request->isJson() || $request->ajax();
    }

    /**
     * Add debug data to response if allowed (local/testing environment with debug enabled).
     */
    public function addDebugDataIfAllowed(ApiResponse $response, Throwable $e): ApiResponse
    {
        if (config('app.debug') && app()->environment(['local', 'testing'])) {
            $debugData = getServiceExceptionMessage($e);

            return $response->withData($debugData);
        }

        return $response;
    }

    /**
     * Create a JSON response from an ApiResponse DTO.
     */
    protected function jsonResponse(ApiResponse $response): JsonResponse
    {
        return response()->json(
            $response->toArray(),
            $response->statusCode,
            [],
            JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );
    }
}

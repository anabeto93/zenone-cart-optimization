<?php

namespace App\DTOs;

class ApiResponse
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly int $statusCode = 200,
        public readonly mixed $data = null,
        public readonly array $errors = []
    ) {}

    /**
     * Create a successful API response.
     */
    public static function success(string $message, int $statusCode = 200, mixed $data = null): self
    {
        return new self(
            success: true,
            message: $message,
            statusCode: $statusCode,
            data: $data
        );
    }

    /**
     * Create a failed API response (client error).
     */
    public static function fail(string $message, int $statusCode = 400, array $errors = []): self
    {
        return new self(
            success: false,
            message: $message,
            statusCode: $statusCode,
            errors: $errors
        );
    }

    /**
     * Create an error API response (server error).
     */
    public static function error(string $message, int $statusCode = 500, array $errors = []): self
    {
        return new self(
            success: false,
            message: $message,
            statusCode: $statusCode,
            errors: $errors
        );
    }

    /**
     * Convert the response to an array.
     */
    public function toArray(): array
    {
        $response = [
            'success' => $this->success,
            'message' => $this->message,
        ];

        if ($this->data !== null) {
            $response['data'] = $this->data;
        }

        if (! empty($this->errors)) {
            $response['errors'] = $this->errors;
        }

        return $response;
    }

    /**
     * Convert the response to JSON.
     */
    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * Check if the response is successful.
     */
    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * Check if the response is a failure.
     */
    public function isFailure(): bool
    {
        return ! $this->success;
    }

    /**
     * Check if the response has data.
     */
    public function hasData(): bool
    {
        return $this->data !== null;
    }

    /**
     * Check if the response has errors.
     */
    public function hasErrors(): bool
    {
        return ! empty($this->errors);
    }

    /**
     * Create a new instance with updated data (immutable).
     */
    public function withData(mixed $data): self
    {
        return new self(
            success: $this->success,
            message: $this->message,
            statusCode: $this->statusCode,
            data: is_array($this->data) && is_array($data)
                ? array_merge($this->data, $data)
                : $data,
            errors: $this->errors
        );
    }
}

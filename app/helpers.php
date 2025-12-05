<?php

declare(strict_types=1);

if (! function_exists('getServiceExceptionMessage')) {
    function getServiceExceptionMessage(Exception|Throwable $e): array
    {
        $error = [];

        if (! app()->environment('production') && config('app.debug')) {
            $error = [
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
            ];

            if (app()->environment(['local', 'testing'])) {
                $error = array_merge($error, [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);
            }
        }

        return $error;
    }
}

if (! function_exists('failedFormRequestValidation')) {
    function failedFormRequestValidation(Illuminate\Contracts\Validation\Validator $validator)
    {
        $final = \App\DTOs\ApiResponse::fail('The given data was invalid.', 422, $validator->errors()->toArray());

        throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json($final, 422));
    }
}

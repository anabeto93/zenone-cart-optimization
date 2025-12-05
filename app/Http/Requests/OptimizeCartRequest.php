<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\CartOptimization\Scoring\OptimizationMode;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OptimizeCartRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mode' => ['sometimes', 'string', Rule::enum(OptimizationMode::class)],
            'include_similar' => ['sometimes', 'boolean'],
            'custom_weights' => ['sometimes', 'array'],
            'custom_weights.price' => ['required_with:custom_weights', 'numeric', 'min:0', 'max:1'],
            'custom_weights.delivery' => ['required_with:custom_weights', 'numeric', 'min:0', 'max:1'],
            'custom_weights.stock' => ['required_with:custom_weights', 'numeric', 'min:0', 'max:1'],
            'custom_weights.match' => ['required_with:custom_weights', 'numeric', 'min:0', 'max:1'],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $validModes = implode(', ', array_map(
            fn (OptimizationMode $mode) => $mode->value,
            OptimizationMode::cases()
        ));

        return [
            'mode.enum' => "The mode must be one of: {$validModes}.",
            'include_similar.boolean' => 'The include_similar field must be true or false.',
            'custom_weights.array' => 'Custom weights must be an object with price, delivery, stock, and match keys.',
            'custom_weights.price.required_with' => 'The price weight is required when using custom weights.',
            'custom_weights.price.min' => 'The price weight must be between 0 and 1.',
            'custom_weights.price.max' => 'The price weight must be between 0 and 1.',
            'custom_weights.delivery.required_with' => 'The delivery weight is required when using custom weights.',
            'custom_weights.delivery.min' => 'The delivery weight must be between 0 and 1.',
            'custom_weights.delivery.max' => 'The delivery weight must be between 0 and 1.',
            'custom_weights.stock.required_with' => 'The stock weight is required when using custom weights.',
            'custom_weights.stock.min' => 'The stock weight must be between 0 and 1.',
            'custom_weights.stock.max' => 'The stock weight must be between 0 and 1.',
            'custom_weights.match.required_with' => 'The match weight is required when using custom weights.',
            'custom_weights.match.min' => 'The match weight must be between 0 and 1.',
            'custom_weights.match.max' => 'The match weight must be between 0 and 1.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator): void
    {
        failedFormRequestValidation($validator);
    }
}

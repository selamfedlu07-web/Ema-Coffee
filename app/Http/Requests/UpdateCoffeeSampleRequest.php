<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCoffeeSampleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'sample_code'      => ['sometimes', 'string', Rule::unique('coffee_samples')->ignore($this->route('coffee_sample'))],
            'origin'           => ['sometimes', 'string', 'max:255'],
            'variety'          => ['nullable', 'string', 'max:255'],
            'process'          => ['nullable', 'string', 'max:255'],
            'harvest_year'     => ['nullable', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'moisture_content' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'screen_size'      => ['nullable', 'numeric', 'min:0'],
            'weight_kg'        => ['nullable', 'numeric', 'min:0'],
            'notes'            => ['nullable', 'string'],
            'status'           => ['sometimes', 'in:pending,graded,rejected'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCoffeeGradingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'coffee_sample_id'      => ['required', 'exists:coffee_samples,id'],
            'grade'                 => ['nullable', 'in:G1,G2,G3'],
            'fragrance_aroma'       => ['required', 'numeric', 'min:0', 'max:10'],
            'flavor'                => ['required', 'numeric', 'min:0', 'max:10'],
            'aftertaste'            => ['required', 'numeric', 'min:0', 'max:10'],
            'acidity'               => ['required', 'numeric', 'min:0', 'max:10'],
            'body'                  => ['required', 'numeric', 'min:0', 'max:10'],
            'balance'               => ['required', 'numeric', 'min:0', 'max:10'],
            'uniformity'            => ['required', 'numeric', 'min:0', 'max:10'],
            'clean_cup'             => ['required', 'numeric', 'min:0', 'max:10'],
            'sweetness'             => ['required', 'numeric', 'min:0', 'max:10'],
            'overall'               => ['required', 'numeric', 'min:0', 'max:10'],
            'defects_category_one'  => ['sometimes', 'integer', 'min:0'],
            'defects_category_two'  => ['sometimes', 'integer', 'min:0'],
            'cupper_notes'          => ['nullable', 'string'],
            'cupping_date'          => ['required', 'date'],
        ];
    }
}

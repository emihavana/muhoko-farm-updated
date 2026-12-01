<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMilkSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sold_date' => ['required', 'date', 'before_or_equal:today', Rule::unique('milk_sales', 'sold_date')],
            'litres' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'sold_date.unique' => 'A sales record already exists for this date. Choose another date.',
        ];
    }
}

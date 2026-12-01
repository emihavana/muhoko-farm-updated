<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'type' => ['required', Rule::in(['Money In', 'Sales', 'Expense'])],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('type', $this->input('type'))),
            ],
            'description' => ['nullable', 'string'],
            'units' => ['nullable', 'numeric', 'between:-99999999.99,99999999.99'],
            'unit_cost' => ['nullable', 'numeric', 'between:0,99999999.99'],
            'amount' => ['required', 'numeric', 'between:0.01,99999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'Choose a category that matches the transaction type.',
        ];
    }
}

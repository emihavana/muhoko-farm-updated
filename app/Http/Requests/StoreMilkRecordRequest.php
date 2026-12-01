<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMilkRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'animal_id' => ['required', 'integer', Rule::exists('animals', 'id')->where('status', 'Lactating')],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'litres' => ['required', 'numeric', 'min:0.01', 'max:999.99'],
            'notes' => ['nullable', 'string'],
        ];
    }
}

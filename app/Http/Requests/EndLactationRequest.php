<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EndLactationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'end_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}

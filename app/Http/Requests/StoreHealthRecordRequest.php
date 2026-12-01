<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHealthRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'visit_date' => ['required', 'date'],
            'vet_name' => ['required', 'string', 'max:255'],
            'reason' => ['required', Rule::in(['Vaccination', 'Sickness', 'Checkup', 'Breeding', 'Other'])],
            'animal_id' => ['nullable', 'integer', 'exists:animals,id'],
            'notes' => ['nullable', 'string'],
        ];
    }
}

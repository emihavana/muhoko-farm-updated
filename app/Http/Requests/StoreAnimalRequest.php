<?php

namespace App\Http\Requests;

use App\Models\Animal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $animal = $this->route('animal');
        $animalId = $animal instanceof Animal ? $animal->id : null;

        return [
            'tag' => ['required', 'string', 'max:50', Rule::unique('animals', 'tag')->ignore($animalId)],
            'name' => ['required', 'string', 'max:100'],
            'breed' => ['required', 'string', 'max:50'],
            'dob' => ['nullable', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in(['Calf', 'Heifer', 'Bull', 'Lactating', 'Dry', 'Pregnant', 'Sold', 'Active', 'Other'])],
            'expected_calving_date' => ['nullable', 'date'],
            'lactation_number' => ['required', 'integer', 'min:0'],
            'dam_id' => [
                'nullable',
                'integer',
                'exists:animals,id',
                ...($animalId ? [Rule::notIn([$animalId])] : []),
            ],
            'sire_id' => ['nullable', 'integer', 'exists:sires,id'],
        ];
    }
}

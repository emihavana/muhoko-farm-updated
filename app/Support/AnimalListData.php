<?php

namespace App\Support;

use App\Models\Animal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AnimalListData
{
    private const TABS = [
        'all' => 'All',
        'calves' => 'Calves',
        'heifers' => 'Heifers',
        'bulls' => 'Bulls',
        'lactating' => 'Lactating',
        'dry' => 'Dry',
        'pregnant' => 'Pregnant',
        'sold' => 'Sold',
    ];

    public function forRequest(Request $request): array
    {
        $status = $request->string('status')->toString() ?: 'all';
        $search = trim($request->string('search')->toString());

        if (! array_key_exists($status, self::TABS)) {
            $status = 'all';
        }

        $query = Animal::query();
        switch ($status) {
            case 'calves':
                $query->where('status', 'Calf');
                break;
            case 'heifers':
                $query->where('status', 'Heifer');
                break;
            case 'bulls':
                $query->where('status', 'Bull');
                break;
            case 'lactating':
                $query->where('status', 'Lactating');
                break;
            case 'dry':
                $query->where('status', 'Dry');
                break;
            case 'pregnant':
                $query->where(function ($builder) {
                    $builder->whereNotNull('expected_calving_date')
                        ->orWhere('status', 'Pregnant');
                })->where('status', '!=', 'Sold');
                break;
            case 'sold':
                $query->where('status', 'Sold');
                break;
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('tag', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('breed', 'like', "%{$search}%");
            });
        }

        $animals = $query->orderBy('tag')->paginate(15)->withQueryString()->through(function (Animal $animal) {
            $age = null;
            if ($animal->dob) {
                $difference = $animal->dob->diff(Carbon::today());
                $age = $difference->y > 0
                    ? "{$difference->y}y {$difference->m}m"
                    : "{$difference->m}m";
            }

            return [
                'id' => $animal->id,
                'tag' => $animal->tag,
                'name' => $animal->name,
                'breed' => $animal->breed,
                'status' => ($animal->status === 'Pregnant' || $animal->expected_calving_date) && $animal->status !== 'Sold'
                    ? 'Pregnant'
                    : $animal->status,
                'dob' => $animal->dob?->toDateString(),
                'age' => $age,
                'expected_calving_date' => $animal->expected_calving_date?->toDateString(),
                'lactation_number' => (int) $animal->lactation_number,
                'dam_id' => $animal->dam_id,
                'sire_id' => $animal->sire_id,
            ];
        });

        return [
            'animals' => $animals,
            'filters' => ['status' => $status, 'search' => $search],
            'tabs' => collect(self::TABS)->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
            ])->values(),
            'counts' => [
                'all' => Animal::count(),
                'calves' => Animal::where('status', 'Calf')->count(),
                'heifers' => Animal::where('status', 'Heifer')->count(),
                'bulls' => Animal::where('status', 'Bull')->count(),
                'lactating' => Animal::where('status', 'Lactating')->count(),
                'dry' => Animal::where('status', 'Dry')->count(),
                'pregnant' => Animal::where(function ($builder) {
                    $builder->whereNotNull('expected_calving_date')
                        ->orWhere('status', 'Pregnant');
                })->where('status', '!=', 'Sold')->count(),
                'sold' => Animal::where('status', 'Sold')->count(),
            ],
        ];
    }
}

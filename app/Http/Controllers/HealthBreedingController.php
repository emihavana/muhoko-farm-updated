<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\HealthRecord;
use App\Http\Requests\StoreHealthRecordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class HealthBreedingController extends Controller
{
    public function index(): Response
    {
        $records = HealthRecord::with('animal:id,tag,name')
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (HealthRecord $record) => [
                'id' => $record->id,
                'visitDate' => $record->visit_date->format('M j, Y'),
                'vet' => $record->vet_name,
                'reason' => $record->reason,
                'cow' => $record->animal?->name ?: $record->animal?->tag ?: '—',
                'tag' => $record->animal?->name ? $record->animal?->tag : null,
                'notes' => $record->notes,
                'recorded' => $record->created_at?->format('M j, Y g:i A'),
            ]);

        return Inertia::render('HealthBreeding/Index', [
            'records' => $records,
            'today' => Carbon::today()->toDateString(),
            'animals' => Animal::orderBy('tag')->get(['id', 'tag', 'name']),
        ]);
    }

    public function store(StoreHealthRecordRequest $request): RedirectResponse
    {
        HealthRecord::create($request->validated());

        return back()->with('success', 'Health and breeding record added.');
    }

    public function destroy(HealthRecord $healthRecord): RedirectResponse
    {
        $healthRecord->delete();

        return back()->with('success', 'Health and breeding record deleted.');
    }
}

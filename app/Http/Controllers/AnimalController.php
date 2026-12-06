<?php

namespace App\Http\Controllers;

use App\Http\Requests\EndLactationRequest;
use App\Http\Requests\StartLactationRequest;
use App\Http\Requests\StoreAnimalRequest;
use App\Models\Animal;
use App\Models\AnimalPicture;
use App\Models\Lactation;
use App\Models\MilkRecord;
use App\Models\Sire;
use App\Support\AnimalListData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AnimalController extends Controller
{
    private const STATUSES = ['Calf', 'Heifer', 'Bull', 'Lactating', 'Dry', 'Pregnant', 'Sold', 'Active', 'Other'];

    public function index(Request $request, AnimalListData $animalListData): Response
    {
        $data = $animalListData->forRequest($request);
        $data['statuses'] = self::STATUSES;
        $data['parentOptions'] = $this->parentOptions();
        $data['suggestedTag'] = $this->suggestedTag();

        return Inertia::render('Animals/Index', $data);
    }

    public function store(StoreAnimalRequest $request): RedirectResponse
    {
        Animal::create($request->validated());

        return back()->with('success', 'Animal added.');
    }

    public function show(Animal $animal): Response
    {
        $animal->load([
            'dam:id,tag,name',
            'sire:id,name,bull_code,breed,notes',
        ]);

        $today = Carbon::today();
        $pictures = $animal->pictures()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get();
        $lactations = $animal->lactations()
            ->orderByDesc('lactation_number')
            ->orderByDesc('start_date')
            ->get();
        $healthHistory = $animal->healthRecords()
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();
        $offspring = Animal::where('dam_id', $animal->id)
            ->orderByDesc('dob')
            ->get(['id', 'tag', 'name', 'status', 'dob']);
        $currentLactation = $lactations->first(fn (Lactation $lactation) => $lactation->end_date === null);
        $lactationStart = $currentLactation?->start_date ?? $this->lactationStartDate($animal, $today);
        $currentProduction = (float) MilkRecord::where('animal_id', $animal->id)
            ->whereDate('record_date', '>=', $lactationStart)
            ->whereDate('record_date', '<=', $today)
            ->sum('litres');
        $currentDaysRecorded = MilkRecord::where('animal_id', $animal->id)
            ->whereDate('record_date', '>=', $lactationStart)
            ->whereDate('record_date', '<=', $today)
            ->distinct()
            ->count('record_date');
        $lactationRows = $lactations->map(function (Lactation $lactation) use ($animal, $currentLactation, $currentProduction, $currentDaysRecorded) {
            $isInProgress = $animal->status === 'Lactating' && $currentLactation?->id === $lactation->id;

            return [
                'id' => $lactation->id,
                'number' => $lactation->lactation_number,
                'startDate' => $lactation->start_date?->format('M j, Y'),
                'endDate' => $lactation->end_date?->format('M j, Y'),
                'totalProduction' => $isInProgress ? $currentProduction : (float) $lactation->total_production,
                'daysRecorded' => $isInProgress ? $currentDaysRecorded : (int) $lactation->days_recorded,
                'averageDailyProduction' => $isInProgress
                    ? ($currentDaysRecorded > 0 ? round($currentProduction / $currentDaysRecorded, 1) : 0)
                    : (float) $lactation->avg_daily_production,
                'inProgress' => $isInProgress,
            ];
        })->values();

        if ($animal->status === 'Lactating' && ! $currentLactation) {
            $lactationRows->prepend([
                'id' => 'current',
                'number' => (int) $animal->lactation_number,
                'startDate' => $lactationStart->format('M j, Y'),
                'endDate' => null,
                'totalProduction' => $currentProduction,
                'daysRecorded' => $currentDaysRecorded,
                'averageDailyProduction' => $currentDaysRecorded > 0 ? round($currentProduction / $currentDaysRecorded, 1) : 0,
                'inProgress' => true,
            ]);
        }

        // Full current-lactation daily production (start -> today, ascending) — for the graph.
        $milkProduction = [];
        if ($animal->status === 'Lactating') {
            $milkProduction = MilkRecord::query()
                ->where('animal_id', $animal->id)
                ->whereDate('record_date', '>=', $lactationStart)
                ->whereDate('record_date', '<=', $today)
                ->selectRaw('record_date, SUM(litres) as litres')
                ->groupBy('record_date')
                ->orderBy('record_date')
                ->get()
                ->map(fn (MilkRecord $record) => [
                    'date' => $record->record_date->format('M j, Y'),
                    'litres' => (float) $record->litres,
                ]);
        }

        // Last 30 days of daily production (newest first) — for the bottom list.
        $milkProductionRecent = [];
        if ($animal->status === 'Lactating') {
            $milkProductionRecent = MilkRecord::query()
                ->where('animal_id', $animal->id)
                ->whereDate('record_date', '>=', $today->copy()->subDays(29))
                ->whereDate('record_date', '<=', $today)
                ->selectRaw('record_date, SUM(litres) as litres')
                ->groupBy('record_date')
                ->orderByDesc('record_date')
                ->get()
                ->map(fn (MilkRecord $record) => [
                    'date' => $record->record_date->format('M j, Y'),
                    'litres' => (float) $record->litres,
                ]);
        }

        $status = ($animal->status === 'Pregnant' || $animal->expected_calving_date)
            && $animal->status !== 'Sold' && $animal->status !== 'Lactating'
            ? 'Pregnant'
            : $animal->status;

        return Inertia::render('Animals/Show', [
            'animal' => [
                'id' => $animal->id,
                'tag' => $animal->tag,
                'name' => $animal->name,
                'breed' => $animal->breed,
                'status' => $status,
                'dob' => $animal->dob?->format('M j, Y'),
                'expectedCalvingDate' => $animal->expected_calving_date?->format('M j, Y'),
                'age' => $animal->dob ? $this->ageLabel($animal->dob, $today) : '—',
                'lactationNumber' => (int) $animal->lactation_number,
                'dam' => $animal->dam ? [
                    'id' => $animal->dam->id,
                    'tag' => $animal->dam->tag,
                    'name' => $animal->dam->name,
                ] : null,
                'sire' => $animal->sire ? [
                    'id' => $animal->sire->id,
                    'name' => $animal->sire->name,
                    'bullCode' => $animal->sire->bull_code,
                    'breed' => $animal->sire->breed,
                    'notes' => $animal->sire->notes,
                ] : null,
            ],
            'animalForm' => [
                'id' => $animal->id,
                'tag' => $animal->tag,
                'name' => $animal->name,
                'breed' => $animal->breed,
                'dob' => $animal->dob?->toDateString(),
                'status' => $status,
                'expected_calving_date' => $animal->expected_calving_date?->toDateString(),
                'lactation_number' => (int) $animal->lactation_number,
                'dam_id' => $animal->dam_id,
                'sire_id' => $animal->sire_id,
            ],
            'statuses' => self::STATUSES,
            'parentOptions' => $this->parentOptions($animal),
            'today' => $today->toDateString(),
            'pictures' => $pictures->map(fn (AnimalPicture $picture) => [
                'id' => $picture->id,
                'name' => $picture->name,
                'url' => str_starts_with($picture->path, 'uploads/')
                    ? '/'.$picture->path
                    : '/storage/'.$picture->path,
                'isPrimary' => $picture->is_primary,
            ]),
            'lactations' => $lactationRows,
            'activeLactationExists' => $currentLactation !== null,
            'currentLactation' => [
                'number' => (int) ($currentLactation?->lactation_number ?? $animal->lactation_number),
                'totalProduction' => $currentProduction,
                'daysRecorded' => $currentDaysRecorded,
                'averageDailyProduction' => $currentDaysRecorded > 0 ? round($currentProduction / $currentDaysRecorded, 1) : 0,
            ],
            'canStartLactation' => in_array($status, ['Dry', 'Pregnant'], true)
                && ! $currentLactation
                && (! $animal->expected_calving_date || $animal->expected_calving_date->lte($today)),
            'healthHistory' => $healthHistory->map(fn ($record) => [
                'id' => $record->id,
                'visitDate' => $record->visit_date->format('M j, Y'),
                'vet' => $record->vet_name,
                'reason' => $record->reason,
                'notes' => $record->notes,
            ]),
            'offspring' => $offspring->map(fn (Animal $child) => [
                'id' => $child->id,
                'tag' => $child->tag,
                'name' => $child->name,
                'status' => $child->status,
                'dob' => $child->dob?->format('M j, Y'),
            ]),
            'milkProduction' => $milkProduction,                // full lactation, ascending — for the graph
            'milkProductionRecent' => $milkProductionRecent,    // last 30 days, descending — for the bottom list
            'lactationStart' => $lactationStart->format('M j, Y'),
            'lactationDay' => $currentDaysRecorded > 0
                ? (int) $lactationStart->diffInDays($today) + 1
                : 0,
        ]);
    }

    public function storePicture(Request $request, Animal $animal): RedirectResponse
    {
        $request->validate([
            'picture' => [
                'required',
                'image',
                'mimes:jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $file = $request->file('picture');
        DB::transaction(function () use ($animal, $file) {
            $animal = Animal::whereKey($animal->id)->lockForUpdate()->firstOrFail();
            $existingCount = $animal->pictures()->count();
            if ($existingCount >= 5) {
                throw ValidationException::withMessages([
                    'picture' => 'An animal can have at most five pictures.',
                ]);
            }

            $path = $file->store("animals/{$animal->id}/pictures", 'public');
            if (! $path) {
                throw new RuntimeException('The animal picture could not be stored.');
            }

            $name = substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 100);
            $animal->pictures()->create([
                'path' => $path,
                'name' => $name ?: 'Animal picture',
                'is_primary' => $existingCount === 0,
            ]);
        });

        return back()->with('success', 'Picture uploaded.');
    }

    public function showPicture(Animal $animal, AnimalPicture $picture): BinaryFileResponse
    {
        abort_unless($picture->animal_id === $animal->id, 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($picture->path), 404);

        return response()->file($disk->path($picture->path), [
            'Content-Type' => $disk->mimeType($picture->path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function setPrimaryPicture(Animal $animal, AnimalPicture $picture): RedirectResponse
    {
        abort_unless($picture->animal_id === $animal->id, 404);

        DB::transaction(function () use ($animal, $picture) {
            $animal = Animal::whereKey($animal->id)->lockForUpdate()->firstOrFail();
            $picture = $animal->pictures()->whereKey($picture->id)->firstOrFail();
            $animal->pictures()->update(['is_primary' => false]);
            $picture->update(['is_primary' => true]);
        });

        return back()->with('success', 'Primary picture updated.');
    }

    public function destroyPicture(Animal $animal, AnimalPicture $picture): RedirectResponse
    {
        abort_unless($picture->animal_id === $animal->id, 404);

        DB::transaction(function () use ($animal, $picture) {
            $animal = Animal::whereKey($animal->id)->lockForUpdate()->firstOrFail();
            $picture = $animal->pictures()->whereKey($picture->id)->firstOrFail();
            $disk = Storage::disk('public');
            if ($disk->exists($picture->path) && ! $disk->delete($picture->path)) {
                throw new RuntimeException('The animal picture could not be deleted.');
            }

            $wasPrimary = $picture->is_primary;
            $picture->delete();

            if ($wasPrimary) {
                $animal->pictures()->orderBy('id')->first()?->update(['is_primary' => true]);
            }
        });

        return back()->with('success', 'Picture deleted.');
    }

    public function startLactation(StartLactationRequest $request, Animal $animal): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($animal, $data) {
            $animal = Animal::whereKey($animal->id)->lockForUpdate()->firstOrFail();
            $isPregnant = $animal->status === 'Pregnant' || $animal->expected_calving_date !== null;

            if (
                ! in_array($animal->status, ['Dry', 'Pregnant'], true) && ! ($animal->expected_calving_date && $isPregnant)
                || in_array($animal->status, ['Sold', 'Bull', 'Calf', 'Lactating'], true)
                || ($animal->expected_calving_date && $animal->expected_calving_date->gt(Carbon::today()))
            ) {
                throw ValidationException::withMessages([
                    'lactation' => 'This animal cannot start a lactation in its current status.',
                ]);
            }

            if ($animal->lactations()->whereNull('end_date')->exists()) {
                throw ValidationException::withMessages([
                    'lactation' => 'An open lactation record already exists for this animal.',
                ]);
            }

            $lastNumber = (int) $animal->lactations()->max('lactation_number');
            $number = max((int) $animal->lactation_number, $lastNumber) + 1;

            $animal->lactations()->create([
                'lactation_number' => $number,
                'start_date' => $data['start_date'] ?? Carbon::today()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);
            $animal->update([
                'lactation_number' => $number,
                'status' => 'Lactating',
            ]);
        });

        return back()->with('success', 'Lactation started.');
    }

    public function endLactation(EndLactationRequest $request, Animal $animal): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($animal, $data) {
            $animal = Animal::whereKey($animal->id)->lockForUpdate()->firstOrFail();

            if ($animal->status !== 'Lactating') {
                throw ValidationException::withMessages([
                    'lactation' => 'This animal does not have an active lactation.',
                ]);
            }

            $endDate = Carbon::parse($data['end_date']);
            $lactation = $animal->lactations()
                ->whereNull('end_date')
                ->orderByDesc('start_date')
                ->first();

            if (! $lactation) {
                $number = max(
                    1,
                    (int) $animal->lactation_number,
                    (int) $animal->lactations()->max('lactation_number'),
                );
                $startDate = $this->lactationStartDate($animal, $endDate);
                $lactation = $animal->lactations()->create([
                    'lactation_number' => $number,
                    'start_date' => $startDate->toDateString(),
                ]);
            }

            $startDate = $lactation->start_date ?? $this->lactationStartDate($animal, $endDate);
            if ($startDate->gt($endDate)) {
                throw ValidationException::withMessages([
                    'end_date' => 'The end date must be on or after the lactation start date.',
                ]);
            }
            $production = MilkRecord::where('animal_id', $animal->id)
                ->whereDate('record_date', '>=', $startDate)
                ->whereDate('record_date', '<=', $endDate)
                ->sum('litres');
            $daysRecorded = MilkRecord::where('animal_id', $animal->id)
                ->whereDate('record_date', '>=', $startDate)
                ->whereDate('record_date', '<=', $endDate)
                ->distinct()
                ->count('record_date');

            $lactation->update([
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'total_production' => $production,
                'days_recorded' => $daysRecorded,
                'avg_daily_production' => $daysRecorded > 0 ? $production / $daysRecorded : 0,
                'notes' => $data['notes'] ?? null,
            ]);
            $animal->update(['status' => 'Dry']);
        });

        return back()->with('success', 'Lactation ended.');
    }

    public function update(StoreAnimalRequest $request, Animal $animal): RedirectResponse
    {
        $animal->update($request->validated());

        return back()->with('success', 'Animal updated.');
    }

    public function destroy(Animal $animal): RedirectResponse
    {
        $animal->delete();

        return back()->with('success', 'Animal deleted.');
    }

    private function parentOptions(?Animal $animal = null): array
    {
        $dams = Animal::query()->where(function (Builder $query) use ($animal) {
            $query->whereIn('status', ['Dry', 'Lactating', 'Pregnant']);
            if ($animal?->dam_id) {
                $query->orWhere('id', $animal->dam_id);
            }
        });
        if ($animal) {
            $dams->where('id', '!=', $animal->id);
        }

        return [
            'dams' => $dams->orderBy('tag')->get(['id', 'tag', 'name']),
            'sires' => Sire::query()->orderBy('name')->orderBy('bull_code')->get(['id', 'name', 'bull_code']),
        ];
    }

    private function suggestedTag(): string
    {
        $lastAnimal = Animal::query()->orderByDesc('id')->first(['id', 'tag']);
        if (! $lastAnimal) {
            return 'M001';
        }

        if (preg_match('/^(.*?)(\d+)$/', $lastAnimal->tag, $matches) === 1) {
            $nextNumber = (int) $matches[2] + 1;

            return strtoupper($matches[1]).str_pad((string) $nextNumber, strlen($matches[2]), '0', STR_PAD_LEFT);
        }

        return sprintf('M%03d', $lastAnimal->id + 1);
    }

    private function lactationStartDate(Animal $animal, Carbon $fallback): Carbon
    {
        if ($animal->last_calving) {
            return $animal->last_calving;
        }

        $lastEndedAt = $animal->lactations()
            ->whereNotNull('end_date')
            ->orderByDesc('lactation_number')
            ->orderByDesc('end_date')
            ->value('end_date');

        if ($lastEndedAt) {
            return Carbon::parse($lastEndedAt)->addDay();
        }

        $firstMilkRecordDate = MilkRecord::where('animal_id', $animal->id)->min('record_date');

        return $firstMilkRecordDate ? Carbon::parse($firstMilkRecordDate) : $fallback;
    }

    private function ageLabel(Carbon $dob, Carbon $today): string
    {
        $years = (int) $dob->diffInYears($today);
        if ($years > 0) {
            return $years.' '.($years === 1 ? 'year' : 'years');
        }

        $months = (int) $dob->diffInMonths($today);

        return $months > 0 ? $months.' '.($months === 1 ? 'month' : 'months') : 'Under 1 month';
    }
}
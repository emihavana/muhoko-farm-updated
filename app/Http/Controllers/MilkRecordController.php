<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\MilkRecord;
use App\Models\MilkSale;
use App\Http\Requests\StoreMilkRecordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class MilkRecordController extends Controller
{
    public function store(StoreMilkRecordRequest $request): RedirectResponse
    {
        $record = $request->validated();

        MilkRecord::updateOrCreate(
            [
                'animal_id' => $record['animal_id'],
                'record_date' => $record['record_date'],
            ],
            [
                'litres' => $record['litres'],
                'notes' => $record['notes'] ?? null,
            ],
        );

        return back()->with('success', 'Production record saved.');
    }

    public function destroy(MilkRecord $milkRecord): RedirectResponse
    {
        $milkRecord->delete();

        return back()->with('success', 'Production record deleted.');
    }

    public function index(Request $request): Response
    {
        $type = $this->recordType($request->string('type')->toString());

        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $chartStart = $today->copy()->subDays(29);
        $monthProduction = (float) MilkRecord::whereDate('record_date', '>=', $monthStart)
            ->whereDate('record_date', '<=', $today)
            ->sum('litres');
        $lactatingCount = Animal::active()->lactating()->count();

        if ($type === 'production') {
            $todayProduction = (float) MilkRecord::whereDate('record_date', $today)->sum('litres');
            $dailyTotals = [];

            foreach (MilkRecord::whereDate('record_date', '>=', $chartStart)
                ->whereDate('record_date', '<=', $today)
                ->get(['record_date', 'litres']) as $record) {
                $dateKey = $record->record_date->toDateString();
                $dailyTotals[$dateKey] = ($dailyTotals[$dateKey] ?? 0) + (float) $record->litres;
            }

            $chart = [];
            for ($date = $chartStart->copy(); $date->lte($today); $date->addDay()) {
                $dateKey = $date->toDateString();
                $chart[] = [
                    'label' => $date->format('j M'),
                    'value' => (float) ($dailyTotals[$dateKey] ?? 0),
                ];
            }

            $records = MilkRecord::with('animal:id,tag,name')
                ->orderByDesc('record_date')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (MilkRecord $record) => [
                    'id' => $record->id,
                    'date' => $record->record_date->format('M j, Y'),
                    'cow' => $record->animal?->name ?: '—',
                    'tag' => $record->animal?->tag ?: '—',
                    'amount' => (float) $record->litres,
                    'notes' => $record->notes,
                ]);

            $stats = [
                'today' => $todayProduction,
                'month' => $monthProduction,
                'lactating' => $lactatingCount,
                'averagePerCow' => $lactatingCount > 0 ? round($todayProduction / $lactatingCount, 1) : 0,
                'efficiency' => 0,
            ];
        } else {
            $monthSales = (float) MilkSale::whereDate('sold_date', '>=', $monthStart)
                ->whereDate('sold_date', '<=', $today)
                ->sum('litres');
            $salesStart = $today->copy()->startOfMonth()->subMonths(5);
            $salesByMonth = [];

            foreach (MilkSale::whereDate('sold_date', '>=', $salesStart)
                ->whereDate('sold_date', '<=', $today)
                ->get(['sold_date', 'litres']) as $sale) {
                $monthKey = $sale->sold_date->format('Y-m');
                $salesByMonth[$monthKey] = ($salesByMonth[$monthKey] ?? 0) + (float) $sale->litres;
            }

            $chart = [];
            for ($month = $salesStart->copy()->startOfMonth(); $month->lte($today); $month->addMonth()) {
                $monthKey = $month->format('Y-m');
                $chart[] = [
                    'label' => $month->format('M'),
                    'value' => (float) ($salesByMonth[$monthKey] ?? 0),
                ];
            }

            $records = MilkSale::orderByDesc('sold_date')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (MilkSale $sale) => [
                    'id' => $sale->id,
                    'date' => $sale->sold_date->format('M j, Y'),
                    'amount' => (float) $sale->litres,
                    'notes' => $sale->notes,
                    'updated' => $sale->updated_at?->format('M j, Y g:i A'),
                ]);

            $stats = [
                'today' => (float) MilkSale::whereDate('sold_date', $today)->sum('litres'),
                'month' => $monthSales,
                'lactating' => $lactatingCount,
                'averagePerCow' => 0,
                'efficiency' => $monthProduction > 0 ? round(($monthSales / $monthProduction) * 100, 1) : 0,
            ];
        }

        return Inertia::render('MilkRecords/Index', [
            'type' => $type,
            'asOf' => $today->format('F j, Y'),
            'today' => $today->toDateString(),
            'lactatingCows' => Animal::active()->lactating()->orderBy('tag')->get(['id', 'tag', 'name']),
            'stats' => $stats,
            'records' => $records,
            'chart' => $chart,
        ]);
    }

    private function recordType(string $type): string
    {
        return in_array($type, ['production', 'sales'], true) ? $type : 'production';
    }
}

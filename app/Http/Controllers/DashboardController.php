<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\MilkRecord;
use App\Models\MilkSale;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $trendStart = $today->copy()->subDays(29);
        $salesStart = $today->copy()->startOfMonth()->subMonths(5);

        $herd = [
            'total' => Animal::active()->count(),
            'heifers' => Animal::active()->heifers()->count(),
            'pregnant' => Animal::active()->pregnant()->count(),
            'lactating' => Animal::active()->lactating()->count(),
        ];

        $statusCounts = Animal::active()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $herdDistribution = collect([
            ['label' => 'Lactating', 'color' => '#198754', 'value' => (int) ($statusCounts['Lactating'] ?? 0)],
            ['label' => 'Dry', 'color' => '#ffc107', 'value' => (int) ($statusCounts['Dry'] ?? 0)],
            ['label' => 'Heifers', 'color' => '#0d6efd', 'value' => (int) ($statusCounts['Heifer'] ?? 0)],
            ['label' => 'Calves', 'color' => '#0dcaf0', 'value' => (int) ($statusCounts['Calf'] ?? 0)],
            ['label' => 'Other', 'color' => '#6c757d', 'value' => (int) $statusCounts
                ->except(['Lactating', 'Dry', 'Heifer', 'Calf'])
                ->sum()],
        ])->filter(fn (array $category) => $category['value'] > 0)->values();

        $productionRecords = MilkRecord::whereDate('record_date', '>=', $trendStart)
            ->whereDate('record_date', '<=', $today)
            ->get(['record_date', 'litres']);
        $dailyProduction = [];
        foreach ($productionRecords as $record) {
            $dateKey = $record->record_date->toDateString();
            $dailyProduction[$dateKey] = ($dailyProduction[$dateKey] ?? 0) + (float) $record->litres;
        }

        $productionTrend = [];
        for ($date = $trendStart->copy(); $date->lte($today); $date->addDay()) {
            $dateKey = $date->toDateString();
            $value = (float) ($dailyProduction[$dateKey] ?? 0);

            $productionTrend[] = [
                'date' => $dateKey,
                'label' => $date->format('j M'),
                'value' => $value,
            ];

        }

        $lactatingAnimals = Animal::active()->lactating()->get(['id', 'name', 'tag']);
        $monthProductionByAnimal = MilkRecord::whereIn('animal_id', $lactatingAnimals->modelKeys())
            ->whereDate('record_date', '>=', $monthStart)
            ->whereDate('record_date', '<=', $today)
            ->get(['animal_id', 'record_date', 'litres'])
            ->groupBy('animal_id');
        $averageDailyProduction = $lactatingAnimals
            ->map(function (Animal $animal) use ($monthProductionByAnimal) {
                $dailyTotals = $monthProductionByAnimal
                    ->get($animal->id, collect())
                    ->groupBy(fn (MilkRecord $record) => $record->record_date->toDateString())
                    ->map(fn ($records) => $records->sum(fn (MilkRecord $record) => (float) $record->litres));

                return [
                    'label' => $animal->name ? "{$animal->name} ({$animal->tag})" : $animal->tag,
                    'value' => round($dailyTotals->avg() ?? 0, 1),
                ];
            })
            ->sortByDesc('value')
            ->values();

        $salesByMonth = [];
        foreach (MilkSale::whereDate('sold_date', '>=', $salesStart)
            ->whereDate('sold_date', '<=', $today)
            ->get(['sold_date', 'litres']) as $sale) {
            $monthKey = $sale->sold_date->format('Y-m');
            $salesByMonth[$monthKey] = ($salesByMonth[$monthKey] ?? 0) + (float) $sale->litres;
        }

        $milkSoldTrend = [];
        for ($month = $salesStart->copy()->startOfMonth(); $month->lte($today); $month->addMonth()) {
            $monthKey = $month->format('Y-m');
            $milkSoldTrend[] = [
                'label' => $month->format('M'),
                'value' => (float) ($salesByMonth[$monthKey] ?? 0),
            ];
        }

        return Inertia::render('Dashboard', [
            'asOf' => $today->format('F j, Y'),
            'stats' => [
                'herd' => $herd,
                'todayProduction' => (float) MilkRecord::whereDate('record_date', $today)->sum('litres'),
                'monthProduction' => (float) MilkRecord::whereDate('record_date', '>=', $monthStart)
                    ->whereDate('record_date', '<=', $today)
                    ->sum('litres'),
                'todaySales' => (float) MilkSale::whereDate('sold_date', $today)->sum('litres'),
                'monthSales' => (float) MilkSale::whereDate('sold_date', '>=', $monthStart)
                    ->whereDate('sold_date', '<=', $today)
                    ->sum('litres'),
            ],
            'herdDistribution' => $herdDistribution,
            'averageDailyProduction' => $averageDailyProduction,
            'productionTrend' => $productionTrend,
            'milkSoldTrend' => $milkSoldTrend,
        ]);
    }
}

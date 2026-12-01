<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\MilkRecord;
use App\Models\MilkSale;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ReportsAnalyticsController extends Controller
{
    public function index(Request $request): Response
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $trendStart = $today->copy()->subDays(29);
        $sixMonthStart = $monthStart->copy()->subMonths(5);
        $report = $request->string('report')->toString();
        $report = in_array($report, ['farm-summary', 'production', 'health', 'financial'], true)
            ? $report
            : 'farm-summary';

        $months = [];
        for ($month = $sixMonthStart->copy(); $month->lte($today); $month->addMonth()) {
            $months[] = [
                'key' => $month->format('Y-m'),
                'label' => $month->format('M Y'),
            ];
        }

        $productionByMonth = array_fill_keys(array_column($months, 'key'), 0.0);
        $salesByMonth = array_fill_keys(array_column($months, 'key'), 0.0);
        $dailyProduction = [];
        $productionRecords = MilkRecord::query()
            ->whereDate('record_date', '>=', $sixMonthStart)
            ->whereDate('record_date', '<=', $today)
            ->get(['record_date', 'litres']);

        foreach ($productionRecords as $record) {
            $monthKey = $record->record_date->format('Y-m');
            $dateKey = $record->record_date->toDateString();
            $productionByMonth[$monthKey] = ($productionByMonth[$monthKey] ?? 0) + (float) $record->litres;
            $dailyProduction[$dateKey] = ($dailyProduction[$dateKey] ?? 0) + (float) $record->litres;
        }

        $salesRecords = MilkSale::query()
            ->whereDate('sold_date', '>=', $sixMonthStart)
            ->whereDate('sold_date', '<=', $today)
            ->get(['sold_date', 'litres']);

        foreach ($salesRecords as $sale) {
            $monthKey = $sale->sold_date->format('Y-m');
            $salesByMonth[$monthKey] = ($salesByMonth[$monthKey] ?? 0) + (float) $sale->litres;
        }

        $monthlyProductionAndSales = collect($months)->map(fn (array $month) => [
            'label' => $month['label'],
            'production' => round((float) ($productionByMonth[$month['key']] ?? 0), 1),
            'sold' => round((float) ($salesByMonth[$month['key']] ?? 0), 1),
        ])->all();

        $productionTrend = [];
        for ($date = $trendStart->copy(); $date->lte($today); $date->addDay()) {
            $dateKey = $date->toDateString();
            $productionTrend[] = [
                'date' => $dateKey,
                'label' => $date->format('j M'),
                'value' => (float) ($dailyProduction[$dateKey] ?? 0),
            ];
        }

        $healthRecords = HealthRecord::query()
            ->whereDate('visit_date', '>=', $sixMonthStart)
            ->whereDate('visit_date', '<=', $today)
            ->get(['visit_date', 'reason', 'animal_id']);
        $healthByMonth = array_fill_keys(array_column($months, 'key'), 0);
        foreach ($healthRecords as $record) {
            $monthKey = $record->visit_date->format('Y-m');
            $healthByMonth[$monthKey] = ($healthByMonth[$monthKey] ?? 0) + 1;
        }

        $healthByReason = $healthRecords
            ->groupBy(fn (HealthRecord $record) => trim((string) $record->reason) ?: 'Unspecified')
            ->map(function ($reasonRecords, string $reason) {
                $latest = $reasonRecords->max(fn (HealthRecord $record) => $record->visit_date->toDateString());

                return [
                    'reason' => $reason,
                    'visits' => $reasonRecords->count(),
                    'lastVisit' => $latest,
                ];
            })
            ->sortByDesc('visits')
            ->values()
            ->all();

        $monthlyHealth = collect($months)->map(fn (array $month) => [
            'label' => $month['label'],
            'visits' => (int) ($healthByMonth[$month['key']] ?? 0),
        ])->all();

        $financeByMonth = [];
        foreach ($months as $month) {
            $financeByMonth[$month['key']] = [
                'moneyIn' => 0.0,
                'sales' => 0.0,
                'expenses' => 0.0,
            ];
        }

        foreach (Transaction::query()
            ->whereDate('date', '>=', $sixMonthStart)
            ->whereDate('date', '<=', $today)
            ->get(['date', 'type', 'amount']) as $transaction) {
            $monthKey = $transaction->date->format('Y-m');
            $column = match ($transaction->type) {
                'Money In' => 'moneyIn',
                'Sales' => 'sales',
                'Expense' => 'expenses',
                default => null,
            };

            if ($column !== null && isset($financeByMonth[$monthKey])) {
                $financeByMonth[$monthKey][$column] += (float) $transaction->amount;
            }
        }

        $monthlyFinancials = collect($months)->map(function (array $month) use ($financeByMonth) {
            $totals = $financeByMonth[$month['key']];

            return [
                'label' => $month['label'],
                'moneyIn' => round($totals['moneyIn'], 2),
                'sales' => round($totals['sales'], 2),
                'expenses' => round($totals['expenses'], 2),
                'net' => round($totals['moneyIn'] + $totals['sales'] - $totals['expenses'], 2),
            ];
        })->all();

        $currentMonthKey = $today->format('Y-m');
        $currentMonthFinancials = $financeByMonth[$currentMonthKey] ?? [
            'moneyIn' => 0.0,
            'sales' => 0.0,
            'expenses' => 0.0,
        ];

        $herdByStatus = Animal::active()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->get()
            ->map(fn ($row) => [
                'status' => $row->status,
                'total' => (int) $row->total,
            ]);

        return Inertia::render('ReportsAnalytics/Index', [
            'report' => $report,
            'asOf' => $today->format('F j, Y'),
            'farmSummary' => [
                'stats' => [
                    'totalHerd' => Animal::active()->count(),
                    'lactating' => Animal::active()->lactating()->count(),
                    'monthProduction' => round((float) ($productionByMonth[$currentMonthKey] ?? 0), 1),
                    'monthSold' => round((float) ($salesByMonth[$currentMonthKey] ?? 0), 1),
                ],
                'herdByStatus' => $herdByStatus,
                'monthly' => $monthlyProductionAndSales,
            ],
            'production' => [
                'stats' => [
                    'today' => (float) ($dailyProduction[$today->toDateString()] ?? 0),
                    'month' => round((float) ($productionByMonth[$currentMonthKey] ?? 0), 1),
                    'last30Days' => round(array_sum(array_column($productionTrend, 'value')), 1),
                    'dailyAverage' => round(array_sum(array_column($productionTrend, 'value')) / max(count($productionTrend), 1), 1),
                ],
                'trend' => $productionTrend,
                'monthly' => $monthlyProductionAndSales,
            ],
            'health' => [
                'stats' => [
                    'thisMonth' => (int) ($healthByMonth[$currentMonthKey] ?? 0),
                    'lastSixMonths' => $healthRecords->count(),
                    'animalsSeen' => $healthRecords->whereNotNull('animal_id')->pluck('animal_id')->unique()->count(),
                ],
                'byReason' => $healthByReason,
                'monthly' => $monthlyHealth,
            ],
            'financial' => [
                'stats' => [
                    'moneyIn' => round($currentMonthFinancials['moneyIn'], 2),
                    'sales' => round($currentMonthFinancials['sales'], 2),
                    'expenses' => round($currentMonthFinancials['expenses'], 2),
                    'net' => round($currentMonthFinancials['moneyIn'] + $currentMonthFinancials['sales'] - $currentMonthFinancials['expenses'], 2),
                ],
                'monthly' => $monthlyFinancials,
            ],
        ]);
    }
}

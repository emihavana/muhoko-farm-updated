<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\MilkRecord;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class LactationPerformanceController extends Controller
{
    public function index(): Response
    {
        $today = Carbon::today();
        $chartStart = $today->copy()->subDays(29);
        $cows = Animal::active()->lactating()->orderBy('tag')->get(['id', 'tag', 'name', 'lactation_number']);
        $records = MilkRecord::query()
            ->whereIn('animal_id', $cows->modelKeys())
            ->whereDate('record_date', '>=', $chartStart)
            ->whereDate('record_date', '<=', $today)
            ->get(['animal_id', 'record_date', 'litres']);

        $dailyByCow = $records
            ->groupBy('animal_id')
            ->map(fn ($cowRecords) => $cowRecords
                ->groupBy(fn (MilkRecord $record) => $record->record_date->toDateString())
                ->map(fn ($dayRecords) => $dayRecords->sum(fn (MilkRecord $record) => (float) $record->litres)));

        $dailyFarmTotals = $records
            ->groupBy(fn (MilkRecord $record) => $record->record_date->toDateString())
            ->map(fn ($dayRecords) => $dayRecords->sum(fn (MilkRecord $record) => (float) $record->litres));

        $chart = [];
        for ($date = $chartStart->copy(); $date->lte($today); $date->addDay()) {
            $dateKey = $date->toDateString();
            $chart[] = [
                'date' => $dateKey,
                'label' => $date->format('j M'),
                'value' => (float) ($dailyFarmTotals[$dateKey] ?? 0),
            ];
        }

        $rows = $cows->map(function (Animal $cow) use ($dailyByCow, $today) {
            $dailyTotals = $dailyByCow->get($cow->id, collect());
            $recordedDays = $dailyTotals->values()->all();
            $average = count($recordedDays) > 0 ? array_sum($recordedDays) / count($recordedDays) : 0;
            $peak = count($recordedDays) > 0 ? max($recordedDays) : 0;
            $lowest = count($recordedDays) > 0 ? min($recordedDays) : 0;
            $currentWeek = 0;
            $previousWeek = 0;

            for ($offset = 0; $offset < 7; $offset++) {
                $currentWeek += (float) ($dailyTotals[$today->copy()->subDays($offset)->toDateString()] ?? 0);
                $previousWeek += (float) ($dailyTotals[$today->copy()->subDays($offset + 7)->toDateString()] ?? 0);
            }

            $currentWeek /= 7;
            $previousWeek /= 7;
            $change = $previousWeek > 0
                ? (($currentWeek - $previousWeek) / $previousWeek) * 100
                : ($currentWeek > 0 ? 100 : 0);
            $status = $change > 5 ? 'Improving' : ($change < -5 ? 'Declining' : 'Stable');

            return [
                'id' => $cow->id,
                'cow' => $cow->name ?: $cow->tag,
                'tag' => $cow->tag,
                'lactationNumber' => (int) $cow->lactation_number,
                'average' => round($average, 1),
                'peak' => round($peak, 1),
                'lowest' => round($lowest, 1),
                'trend' => sprintf('%+.1f%%', $change),
                'status' => $status,
            ];
        });

        $maxAverage = (float) $rows->max('average');
        $rows = $rows
            ->map(fn (array $row) => $row + [
                'performance' => $maxAverage > 0 ? (int) round(($row['average'] / $maxAverage) * 100) : 0,
            ])
            ->sortByDesc('average')
            ->values();

        return Inertia::render('LactationPerformance/Index', [
            'asOf' => $today->format('F j, Y'),
            'summary' => [
                'improving' => $rows->where('status', 'Improving')->count(),
                'stable' => $rows->where('status', 'Stable')->count(),
                'declining' => $rows->where('status', 'Declining')->count(),
                'total' => $cows->count(),
            ],
            'chart' => $chart,
            'cows' => $rows,
        ]);
    }
}

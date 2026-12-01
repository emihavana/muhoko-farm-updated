<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\MilkRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LactationPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_performance_report_compares_lactating_cows_and_excludes_other_statuses(): void
    {
        $this->actingAs(User::factory()->create());
        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));
        $today = Carbon::today();
        $improvingCow = Animal::create([
            'tag' => 'L-001',
            'name' => 'Daisy',
            'status' => 'Lactating',
            'lactation_number' => 2,
        ]);
        Animal::create(['tag' => 'L-002', 'status' => 'Lactating']);
        $dryCow = Animal::create(['tag' => 'D-001', 'status' => 'Dry']);

        MilkRecord::create([
            'animal_id' => $improvingCow->id,
            'record_date' => $today->copy()->subDays(20)->toDateString(),
            'litres' => 4,
        ]);
        MilkRecord::create([
            'animal_id' => $improvingCow->id,
            'record_date' => $today->copy()->subDays(7)->toDateString(),
            'litres' => 7,
        ]);
        MilkRecord::create([
            'animal_id' => $improvingCow->id,
            'record_date' => $today->toDateString(),
            'litres' => 14,
        ]);
        MilkRecord::create([
            'animal_id' => $dryCow->id,
            'record_date' => $today->toDateString(),
            'litres' => 50,
        ]);

        $this->get(route('lactation-performance.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('LactationPerformance/Index')
                ->where('summary.improving', 1)
                ->where('summary.stable', 1)
                ->where('summary.declining', 0)
                ->where('summary.total', 2)
                ->has('chart', 30)
                ->where('chart.9.value', 4)
                ->where('chart.29.value', 14)
                ->has('cows', 2)
                ->where('cows.0.tag', 'L-001')
                ->where('cows.0.lactationNumber', 2)
                ->where('cows.0.average', 8.3)
                ->where('cows.0.peak', 14)
                ->where('cows.0.lowest', 4)
                ->where('cows.0.status', 'Improving')
                ->where('cows.0.performance', 100)
                ->where('cows.1.status', 'Stable')
                ->where('cows.1.average', 0)
            );

        Carbon::setTestNow();
    }
}

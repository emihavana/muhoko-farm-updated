<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\MilkRecord;
use App\Models\MilkSale;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportsAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_include_farm_production_health_and_transaction_summaries(): void
    {
        $this->actingAs(User::factory()->create());
        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));
        $today = Carbon::today()->toDateString();
        $cow = Animal::create(['tag' => 'L-001', 'status' => 'Lactating']);
        MilkRecord::create(['animal_id' => $cow->id, 'record_date' => $today, 'litres' => 12.5]);
        MilkRecord::create([
            'animal_id' => $cow->id,
            'record_date' => Carbon::today()->subMonth()->startOfMonth()->addDays(10)->toDateString(),
            'litres' => 20,
        ]);
        MilkSale::create(['sold_date' => $today, 'litres' => 8]);
        MilkSale::create([
            'sold_date' => Carbon::today()->subMonth()->startOfMonth()->addDays(10)->toDateString(),
            'litres' => 5,
        ]);
        HealthRecord::create([
            'visit_date' => $today,
            'vet_name' => 'Dr. K',
            'reason' => 'Vaccination',
            'animal_id' => $cow->id,
        ]);
        Transaction::create([
            'date' => $today,
            'type' => 'Money In',
            'category_name' => 'Livestock',
            'amount' => 80,
        ]);
        Transaction::create([
            'date' => $today,
            'type' => 'Sales',
            'category_name' => 'Milk',
            'amount' => 100,
        ]);
        Transaction::create([
            'date' => $today,
            'type' => 'Expense',
            'category_name' => 'Feed',
            'amount' => 40,
        ]);

        $this->get(route('reports-analytics.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('ReportsAnalytics/Index')
                ->where('report', 'farm-summary')
                ->where('farmSummary.stats.totalHerd', 1)
                ->where('farmSummary.stats.lactating', 1)
                ->where('farmSummary.stats.monthProduction', 12.5)
                ->where('farmSummary.stats.monthSold', 8)
                ->has('farmSummary.monthly', 6)
                ->where('farmSummary.monthly.4.production', 20)
                ->where('farmSummary.monthly.4.sold', 5)
                ->where('production.stats.today', 12.5)
                ->where('production.stats.month', 12.5)
                ->where('production.stats.last30Days', 12.5)
                ->where('health.stats.thisMonth', 1)
                ->where('health.stats.animalsSeen', 1)
                ->where('health.byReason.0.reason', 'Vaccination')
                ->where('financial.stats.moneyIn', 80)
                ->where('financial.stats.sales', 100)
                ->where('financial.stats.expenses', 40)
                ->where('financial.stats.net', 140)
                ->has('financial.monthly', 6)
            );

        $this->get(route('reports-analytics.index', ['report' => 'health']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('ReportsAnalytics/Index')
                ->where('report', 'health')
                ->where('health.stats.lastSixMonths', 1)
            );

        Carbon::setTestNow();
    }

    public function test_empty_reports_return_zeroed_summaries_and_charts(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('reports-analytics.index', ['report' => 'financial']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('ReportsAnalytics/Index')
                ->where('report', 'financial')
                ->where('financial.stats.net', 0)
                ->has('financial.monthly', 6)
                ->where('farmSummary.stats.totalHerd', 0)
                ->where('production.stats.last30Days', 0)
                ->where('health.stats.lastSixMonths', 0)
                ->has('health.byReason', 0)
            );
    }
}

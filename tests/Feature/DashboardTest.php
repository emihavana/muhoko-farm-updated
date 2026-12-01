<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get('/dashboard');
        $response->assertStatus(200);
    }

    public function test_dashboard_includes_herd_and_milk_metrics_for_its_charts()
    {
        $this->actingAs(User::factory()->create());
        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));
        $today = Carbon::today();

        \App\Models\Animal::create(['tag' => 'H-001', 'status' => 'Heifer']);
        \App\Models\Animal::create([
            'tag' => 'C-001',
            'status' => 'Lactating',
            'expected_calving_date' => $today->copy()->addMonths(2)->toDateString(),
        ]);
        \App\Models\Animal::create(['tag' => 'D-001', 'status' => 'Dry']);
        \App\Models\Animal::create(['tag' => 'K-001', 'status' => 'Calf']);
        \App\Models\Animal::create(['tag' => 'S-001', 'status' => 'Sold']);

        $lactatingAnimal = \App\Models\Animal::where('tag', 'C-001')->firstOrFail();
        \App\Models\MilkRecord::create([
            'animal_id' => $lactatingAnimal->id,
            'litres' => 12.5,
            'record_date' => $today->toDateString(),
        ]);
        \App\Models\MilkRecord::create([
            'animal_id' => $lactatingAnimal->id,
            'litres' => 5,
            'record_date' => $today->copy()->subDay()->toDateString(),
        ]);
        \App\Models\MilkSale::create([
            'litres' => 8,
            'sold_date' => $today->toDateString(),
        ]);

        $response = $this->get('/dashboard');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.herd.total', 4)
            ->where('stats.herd.heifers', 1)
            ->where('stats.herd.pregnant', 1)
            ->where('stats.herd.lactating', 1)
            ->where('stats.todayProduction', 12.5)
            ->where('stats.monthProduction', 17.5)
            ->where('stats.todaySales', 8)
            ->where('stats.monthSales', 8)
            ->has('herdDistribution', 4)
            ->has('averageDailyProduction', 1)
            ->where('averageDailyProduction.0.label', 'C-001')
            ->where('averageDailyProduction.0.value', 8.8)
            ->has('productionTrend', 30)
            ->where('productionTrend.28.value', 5)
            ->where('productionTrend.29.value', 12.5)
            ->has('milkSoldTrend', 6)
            ->where('milkSoldTrend.5.value', 8)
        );

        Carbon::setTestNow();
    }
}

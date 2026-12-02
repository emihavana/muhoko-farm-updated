<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\MilkRecord;
use App\Models\MilkSale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MilkRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_add_production_and_sales_records(): void
    {
        $this->actingAs(User::factory()->create());
        $today = Carbon::today()->toDateString();
        $cow = Animal::create(['tag' => 'L-001', 'name' => 'Daisy', 'status' => 'Lactating']);

        $this->post(route('milk-records.store'), [
            'type' => 'production',
            'animal_id' => $cow->id,
            'record_date' => $today,
            'litres' => 14.5,
            'notes' => 'Evening milking',
        ])->assertRedirect(route('milk-records.index', ['type' => 'production']));

        $this->assertDatabaseHas('milk_records', [
            'animal_id' => $cow->id,
            'record_date' => $today,
            'litres' => 14.5,
            'notes' => 'Evening milking',
        ]);

        $this->post(route('milk-records.store'), [
            'type' => 'sales',
            'sold_date' => $today,
            'litres' => 10,
            'notes' => 'Local delivery',
        ])->assertRedirect(route('milk-records.index', ['type' => 'sales']));

        $this->assertDatabaseHas('milk_sales', [
            'sold_date' => $today,
            'litres' => 10,
            'notes' => 'Local delivery',
        ]);
    }

    public function test_second_production_entry_for_same_cow_and_date_updates_existing_record(): void
    {
        $this->actingAs(User::factory()->create());
        $today = Carbon::today()->toDateString();
        $cow = Animal::create(['tag' => 'L-001', 'name' => 'Daisy', 'status' => 'Lactating']);

        $payload = [
            'animal_id' => $cow->id,
            'record_date' => $today,
            'litres' => 14.5,
            'notes' => 'Initial entry',
        ];

        $this->post(route('milk-records.store'), $payload);
        $record = MilkRecord::sole();

        $this->from(route('milk-records.index', ['type' => 'production']))
            ->post(route('milk-records.store'), [
            ...$payload,
            'litres' => 15.25,
            'notes' => 'Corrected entry',
        ])->assertSessionHas('success', 'Production record saved.');

        $this->assertDatabaseCount('milk_records', 1);
        $this->assertDatabaseHas('milk_records', [
            'id' => $record->id,
            'animal_id' => $cow->id,
            'record_date' => $today,
            'litres' => 15.25,
            'notes' => 'Corrected entry',
        ]);
    }

    public function test_production_page_shows_metrics_records_and_chart_data(): void
    {
        $this->actingAs(User::factory()->create());
        $today = Carbon::today();
        $cow = Animal::create(['tag' => 'L-001', 'name' => 'Daisy', 'status' => 'Lactating']);

        MilkRecord::create([
            'animal_id' => $cow->id,
            'litres' => 12.5,
            'record_date' => $today->toDateString(),
            'notes' => 'Morning milking',
        ]);
        MilkRecord::create([
            'animal_id' => $cow->id,
            'litres' => 5,
            'record_date' => $today->copy()->subDay()->toDateString(),
        ]);

        $this->get(route('milk-records.index', ['type' => 'production']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('MilkRecords/Index')
                ->where('type', 'production')
                ->where('stats.today', 12.5)
                ->where('stats.month', 17.5)
                ->where('stats.lactating', 1)
                ->where('stats.averagePerCow', 12.5)
                ->has('records.data', 2)
                ->where('records.data.0.cow', 'Daisy')
                ->where('records.data.0.tag', 'L-001')
                ->has('chart', 30)
            );
    }

    public function test_sales_page_shows_monthly_efficiency_and_six_month_chart(): void
    {
        $this->actingAs(User::factory()->create());
        $today = Carbon::today();
        $cow = Animal::create(['tag' => 'L-001', 'status' => 'Lactating']);
        MilkRecord::create([
            'animal_id' => $cow->id,
            'litres' => 20,
            'record_date' => $today->toDateString(),
        ]);
        MilkSale::create(['litres' => 8, 'sold_date' => $today->toDateString(), 'notes' => 'Delivery']);
        MilkSale::create(['litres' => 2, 'sold_date' => $today->copy()->subDay()->toDateString()]);

        $this->get(route('milk-records.index', ['type' => 'sales']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('MilkRecords/Index')
                ->where('type', 'sales')
                ->where('stats.today', 8)
                ->where('stats.month', 10)
                ->where('stats.efficiency', 50)
                ->has('records.data', 2)
                ->has('records.data.0.updated')
                ->has('chart', 6)
            );
    }
}

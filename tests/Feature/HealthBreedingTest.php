<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HealthBreedingTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_and_breeding_records_are_paginated_with_animal_details(): void
    {
        $this->actingAs(User::factory()->create());
        $animal = Animal::create(['tag' => 'H-001', 'name' => 'Daisy', 'status' => 'Lactating']);
        $visitDate = Carbon::today()->toDateString();

        foreach (range(1, 16) as $index) {
            HealthRecord::create([
                'visit_date' => $visitDate,
                'vet_name' => 'Dr. Smith',
                'reason' => 'Checkup',
                'animal_id' => $animal->id,
            ]);
        }

        $this->get(route('health-breeding.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('HealthBreeding/Index')
                ->where('records.total', 16)
                ->where('records.last_page', 2)
                ->has('records.data', 15)
                ->where('records.data.0.vet', 'Dr. Smith')
                ->where('records.data.0.cow', 'Daisy')
                ->where('records.data.0.tag', 'H-001')
            );
    }

    public function test_users_can_create_and_delete_health_and_breeding_records(): void
    {
        $this->actingAs(User::factory()->create());
        $animal = Animal::create(['tag' => 'H-002', 'name' => 'Clover', 'status' => 'Heifer']);
        $visitDate = Carbon::today()->toDateString();

        $this->get(route('health-breeding.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('HealthBreeding/Index')
                ->has('animals', 1)
                ->where('animals.0.tag', 'H-002')
            );

        $this->from(route('health-breeding.index'))->post(route('health-records.store'), [
            'visit_date' => $visitDate,
            'vet_name' => 'Dr. Green',
            'reason' => 'Breeding',
            'animal_id' => $animal->id,
            'notes' => 'Follow-up in three weeks',
        ])->assertRedirect(route('health-breeding.index'));

        $record = HealthRecord::firstOrFail();
        $this->assertDatabaseHas('health_records', [
            'id' => $record->id,
            'animal_id' => $animal->id,
            'reason' => 'Breeding',
            'notes' => 'Follow-up in three weeks',
        ]);

        $this->from(route('health-breeding.index'))
            ->delete(route('health-records.destroy', $record))
            ->assertRedirect(route('health-breeding.index'));

        $this->assertDatabaseMissing('health_records', ['id' => $record->id]);
    }
}

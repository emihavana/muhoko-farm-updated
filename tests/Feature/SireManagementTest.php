<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Sire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SireManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_create_search_update_and_delete_sires(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('sires.index'))->post(route('sires.store'), [
            'name' => 'Milo',
            'breed' => 'Jersey',
            'bull_code' => 'B-001',
            'notes' => 'Proven sire.',
        ])->assertRedirect(route('sires.index'));

        $sire = Sire::where('bull_code', 'B-001')->firstOrFail();
        $this->assertDatabaseHas('sires', [
            'id' => $sire->id,
            'notes' => 'Proven sire.',
        ]);

        $this->get(route('animals.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('parentOptions.sires.0.bull_code', 'B-001')
            );

        $this->get(route('sires.index', ['search' => 'Proven']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sires/Index')
                ->where('filters.search', 'Proven')
                ->where('sires.total', 1)
                ->where('sires.data.0.bullCode', 'B-001')
            );

        $this->from(route('sires.index'))->put(route('sires.update', $sire), [
            'name' => 'Milo Prime',
            'breed' => 'Jersey',
            'bull_code' => 'B-001',
            'notes' => 'Updated sire notes.',
        ])->assertRedirect(route('sires.index'));

        $this->assertDatabaseHas('sires', [
            'id' => $sire->id,
            'name' => 'Milo Prime',
            'notes' => 'Updated sire notes.',
        ]);

        $offspring = Animal::create([
            'tag' => 'C-001',
            'status' => 'Calf',
            'sire_id' => $sire->id,
        ]);

        $this->from(route('sires.index'))->delete(route('sires.destroy', $sire))->assertRedirect(route('sires.index'));
        $this->assertDatabaseMissing('sires', ['id' => $sire->id]);
        $this->assertDatabaseHas('animals', ['id' => $offspring->id, 'sire_id' => null]);
    }
}

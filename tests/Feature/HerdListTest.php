<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Sire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HerdListTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_can_view_the_herd_list_and_filter_by_tab(): void
    {
        $this->actingAs(User::factory()->create());

        Animal::create(['tag' => 'H-001', 'name' => 'Daisy', 'breed' => 'Holstein', 'status' => 'Heifer']);
        Animal::create(['tag' => 'B-001', 'name' => 'Milo animal', 'breed' => 'Jersey', 'status' => 'Bull']);
        Sire::create(['name' => 'Milo', 'breed' => 'Jersey', 'bull_code' => 'B-001']);
        Animal::create(['tag' => 'S-001', 'name' => 'Sold cow', 'status' => 'Sold']);

        $this->get(route('animals.index', ['status' => 'heifers', 'search' => 'Daisy']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Animals/Index')
                ->where('filters.status', 'heifers')
                ->where('filters.search', 'Daisy')
                ->where('animals.total', 1)
                ->where('animals.data.0.tag', 'H-001')
                ->where('counts.all', 3)
                ->where('counts.heifers', 1)
                ->where('counts.bulls', 1)
                ->where('counts.sold', 1)
                ->where('parentOptions.dams.0.tag', 'H-001')
                ->where('parentOptions.sires.0.bull_code', 'B-001')
                ->has('tabs', 8)
            );
    }

    public function test_new_cow_tag_suggestion_starts_at_M001_when_the_herd_is_empty(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('animals.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Animals/Index')
                ->where('suggestedTag', 'M001')
            );
    }

    public function test_new_cow_tag_suggestion_increments_the_tag_of_the_last_added_animal(): void
    {
        $this->actingAs(User::factory()->create());
        Animal::create(['tag' => 'M020', 'status' => 'Calf']);
        Animal::create(['tag' => 'm016', 'status' => 'Calf']);

        $this->get(route('animals.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Animals/Index')
                ->where('suggestedTag', 'M017')
            );
    }

    public function test_animal_create_edit_and_delete_actions_persist_changes(): void
    {
        $this->actingAs(User::factory()->create());

        $dam = Animal::create(['tag' => 'D-001', 'name' => 'Daisy', 'status' => 'Lactating']);
        $sire = Sire::create(['name' => 'Milo', 'bull_code' => 'B-001']);

        $this->post(route('animals.store'), [
            'tag' => 'C-001',
            'name' => 'Clover',
            'breed' => 'Jersey',
            'status' => 'Heifer',
            'dob' => '2024-01-15',
            'expected_calving_date' => null,
            'dam_id' => $dam->id,
            'sire_id' => $sire->id,
        ])->assertRedirect(route('animals.index'));

        $animal = Animal::where('tag', 'C-001')->firstOrFail();

        $this->put(route('animals.update', $animal), [
            'tag' => 'C-001',
            'name' => 'Clover Belle',
            'breed' => 'Jersey',
            'status' => 'Lactating',
            'dob' => '2024-01-15',
            'expected_calving_date' => null,
            'dam_id' => $dam->id,
            'sire_id' => $sire->id,
        ])->assertRedirect(route('animals.index'));

        $this->assertDatabaseHas('animals', [
            'id' => $animal->id,
            'name' => 'Clover Belle',
            'status' => 'Lactating',
            'dam_id' => $dam->id,
            'sire_id' => $sire->id,
        ]);

        $this->from(route('animals.index'))
            ->delete(route('animals.destroy', $animal))
            ->assertRedirect(route('animals.index'));
        $this->assertDatabaseMissing('animals', ['id' => $animal->id]);
    }
}

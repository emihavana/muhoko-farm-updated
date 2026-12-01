<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\AnimalPicture;
use App\Models\HealthRecord;
use App\Models\Lactation;
use App\Models\MilkRecord;
use App\Models\Sire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnimalProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_upload_animal_pictures(): void
    {
        $this->actingAs(User::factory()->create());
        Storage::fake('public');
        $animal = Animal::create(['tag' => 'P-001', 'name' => 'Daisy', 'status' => 'Dry']);

        $this->from(route('animals.show', $animal))
            ->post(route('animals.pictures.store', $animal), [
                'picture' => UploadedFile::fake()->image('daisy.png'),
            ])
            ->assertRedirect(route('animals.show', $animal));

        $picture = AnimalPicture::firstOrFail();
        $this->assertDatabaseHas('animal_pictures', [
            'id' => $picture->id,
            'animal_id' => $animal->id,
            'is_primary' => true,
        ]);
        Storage::disk('public')->assertExists($picture->path);
    }

    public function test_animal_profile_includes_related_care_and_production_history(): void
    {
        $this->actingAs(User::factory()->create());

        $dam = Animal::create(['tag' => 'D-001', 'name' => 'Daisy', 'status' => 'Dry']);
        Animal::create(['tag' => 'D-002', 'name' => 'Clover Senior', 'status' => 'Lactating']);
        Animal::create(['tag' => 'H-001', 'name' => 'Heifer', 'status' => 'Heifer']);
        $sire = Sire::create(['name' => 'Buster', 'bull_code' => 'S-001']);
        $animal = Animal::create([
            'tag' => 'C-001',
            'name' => 'Clover',
            'breed' => 'Jersey',
            'dob' => '2023-01-15',
            'status' => 'Lactating',
            'lactation_number' => 1,
            'dam_id' => $dam->id,
            'sire_id' => $sire->id,
        ]);
        Animal::create(['tag' => 'O-001', 'name' => 'Calf', 'status' => 'Calf', 'dam_id' => $animal->id]);
        AnimalPicture::create([
            'animal_id' => $animal->id,
            'path' => "animals/{$animal->id}/pictures/cow.webp",
            'name' => 'Clover',
            'is_primary' => true,
        ]);
        Lactation::create([
            'animal_id' => $animal->id,
            'lactation_number' => 1,
            'start_date' => Carbon::today()->subDays(10)->toDateString(),
        ]);
        HealthRecord::create([
            'animal_id' => $animal->id,
            'visit_date' => Carbon::today()->toDateString(),
            'vet_name' => 'Dr. Green',
            'reason' => 'Checkup',
            'notes' => 'Healthy',
        ]);
        MilkRecord::create([
            'animal_id' => $animal->id,
            'record_date' => Carbon::today()->toDateString(),
            'litres' => 12.5,
        ]);

        $this->get(route('animals.show', $animal))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Animals/Show')
                ->where('animal.name', 'Clover')
                ->where('animal.status', 'Lactating')
                ->where('animal.dam.tag', 'D-001')
                ->where('animal.sire.bullCode', 'S-001')
                ->has('parentOptions.dams', 2)
                ->where('parentOptions.dams.0.tag', 'D-001')
                ->where('parentOptions.dams.1.tag', 'D-002')
                ->where('parentOptions.sires.0.bull_code', 'S-001')
                ->has('pictures', 1)
                ->where('pictures.0.isPrimary', true)
                ->has('lactations', 1)
                ->where('lactations.0.inProgress', true)
                ->where('lactations.0.totalProduction', 12.5)
                ->where('lactations.0.daysRecorded', 1)
                ->where('healthHistory.0.reason', 'Checkup')
                ->where('offspring.0.tag', 'O-001')
                ->where('milkProduction.0.litres', 12.5)
            );
    }

    public function test_lactating_animal_without_a_lactation_record_gets_an_in_progress_row(): void
    {
        $this->actingAs(User::factory()->create());
        $animal = Animal::create(['tag' => 'L-002', 'status' => 'Lactating', 'lactation_number' => 4]);
        Lactation::create([
            'animal_id' => $animal->id,
            'lactation_number' => 3,
            'start_date' => Carbon::today()->subDays(100)->toDateString(),
            'end_date' => Carbon::yesterday()->toDateString(),
            'total_production' => 900,
            'days_recorded' => 90,
            'avg_daily_production' => 10,
        ]);
        MilkRecord::create([
            'animal_id' => $animal->id,
            'record_date' => Carbon::today()->toDateString(),
            'litres' => 8.5,
        ]);

        $this->get(route('animals.show', $animal))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Animals/Show')
                ->has('lactations', 2)
                ->where('lactations.0.id', 'current')
                ->where('lactations.0.number', 4)
                ->where('lactations.0.inProgress', true)
                ->where('lactations.0.totalProduction', 8.5)
                ->where('lactations.0.daysRecorded', 1)
            );
    }

    public function test_lactation_actions_update_status_and_finalize_production_totals(): void
    {
        $this->actingAs(User::factory()->create());
        $animal = Animal::create(['tag' => 'L-001', 'status' => 'Dry', 'lactation_number' => 2]);

        $this->from(route('animals.show', $animal))->post(route('animals.lactations.start', $animal), [
            'start_date' => Carbon::today()->toDateString(),
        ])
            ->assertRedirect(route('animals.show', $animal));

        $this->assertDatabaseHas('animals', [
            'id' => $animal->id,
            'status' => 'Lactating',
            'lactation_number' => 3,
        ]);

        MilkRecord::create([
            'animal_id' => $animal->id,
            'record_date' => Carbon::today()->toDateString(),
            'litres' => 16.25,
        ]);

        $this->from(route('animals.show', $animal))->post(route('animals.lactations.end', $animal), [
            'end_date' => Carbon::today()->toDateString(),
        ])
            ->assertRedirect(route('animals.show', $animal));

        $this->assertDatabaseHas('animals', ['id' => $animal->id, 'status' => 'Dry']);
        $this->assertDatabaseHas('lactations', [
            'animal_id' => $animal->id,
            'lactation_number' => 3,
            'end_date' => Carbon::today()->toDateString().' 00:00:00',
            'total_production' => 16.25,
            'days_recorded' => 1,
            'avg_daily_production' => 16.25,
        ]);
    }
}

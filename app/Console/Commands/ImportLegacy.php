<?php
// app/Console/Commands/ImportLegacy.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportLegacy extends Command
{
    protected $signature = 'app:import-legacy';
    protected $description = 'Copy legacy farm data into the new schema (IDs preserved)';

    public function handle(): int
    {
        $old = DB::connection('legacy');

        $adminId = DB::table('users')->value('id');
        if (!$adminId) {
            $this->error('No user found in new DB. Run the AdminUserSeeder first.');
            return self::FAILURE;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // --- Categories ---
        $this->copy($old, 'categories', 'categories', fn($r) => [
            'id'           => $r->id,
            'name'         => $r->name,
            'type'         => $r->type,
            'pnl_category' => $r->pnl_category,
        ]);

        // --- Create categories used by transactions but missing from categories ---
        $known = DB::table('categories')->pluck('id', 'name')->toArray();
        $old->table('transactions')->select('type', 'category')->distinct()->get()
            ->each(function ($r) use (&$known) {
                if (!isset($known[$r->category])) {
                    $id = DB::table('categories')->insertGetId([
                        'name'         => $r->category,
                        'type'         => $r->type,
                        'pnl_category' => $r->category,
                    ]);
                    $known[$r->category] = $id;
                    $this->warn("Created missing category: {$r->category} ({$r->type})");
                }
            });

        // --- Sires ---
        $this->copy($old, 'sires', 'sires', fn($r) => [
            'id'               => $r->sire_id,
            'name'             => $r->name,
            'breed'            => $r->breed,
            'bull_code'        => $r->bull_code,
            'notes'            => $r->notes,
            'pedigree_percent' => $r->pedigree_percent,
            'sample_flag'      => $r->sample_flag,
            'created_at'       => now(),
            'updated_at'       => $r->last_updated ?? now(),
        ], 'sire_id');

        // --- Animals ---
        $this->copy($old, 'cows', 'animals', fn($r) => [
            'id'                    => $r->cow_id,
            'tag'                   => $r->tag,
            'name'                  => $r->name,
            'dob'                   => $this->date($r->dob ?? $r->birth_date),
            'breed'                 => $r->breed,
            'pedigree_percent'      => $r->pedigree_percent,
            'dam_id'                => $r->dam_id,
            'sire_id'               => $r->sire_id,
            'lactation_number'      => $r->lactation_number,
            'last_calving'          => $this->date($r->last_calving),
            'status'                => $r->status,
            'dry_start_date'        => $this->date($r->dry_start_date),
            'expected_calving_date' => $this->date($r->expected_calving_date),
            'pregnancy_notes'       => $r->pregnancy_notes,
            'created_at'            => now(),
            'updated_at'            => $this->date($r->last_updated) ?? now(),
        ], 'cow_id');

        // --- Animal pictures ---
        $this->copy($old, 'cow_pictures', 'animal_pictures', fn($r) => [
            'id'             => $r->picture_id,
            'animal_id'      => $r->cow_id,
            'path'           => $r->picture_path,
            'thumbnail_path' => $r->thumbnail_path,
            'name'           => $r->picture_name,
            'is_primary'     => $r->is_primary,
            'notes'          => $r->notes,
            'created_at'     => $this->date($r->upload_date) ?? now(),
            'updated_at'     => $this->date($r->upload_date) ?? now(),
        ], 'picture_id');

        // --- Milk records ---
        $this->copy($old, 'milkrecords', 'milk_records', fn($r) => [
            'id'          => $r->record_id,
            'animal_id'   => $r->cow_id,
            'litres'      => $r->milk_amount,
            'record_date' => $this->date($r->record_date),
            'notes'       => $r->notes,
            'created_at'  => $this->date($r->created_at) ?? now(),
            'updated_at'  => $this->date($r->last_updated ?? $r->created_at) ?? now(),
        ], 'record_id');

        // --- Milk sales ---
        $this->copy($old, 'dailymilksold', 'milk_sales', fn($r) => [
            'id'         => $r->id,
            'sold_date'  => $this->date($r->sold_date),
            'litres'     => $r->total_milk_sold,
            'notes'      => $r->notes,
            'created_at' => $this->date($r->created_at) ?? now(),
            'updated_at' => $this->date($r->updated_at ?? $r->created_at) ?? now(),
        ]);

        // --- Health records ---
        $this->copy($old, 'healthrecords', 'health_records', fn($r) => [
            'id'         => $r->record_id,
            'visit_date' => $this->date($r->visit_date),
            'vet_name'   => $r->vet_name,
            'reason'     => $r->reason,
            'animal_id'  => $r->cow_id,
            'notes'      => $r->notes,
            'created_at' => $this->date($r->created_at) ?? now(),
            'updated_at' => $this->date($r->created_at) ?? now(),
        ], 'record_id');

        // --- Lactations ---
        $this->copy($old, 'lactationhistory', 'lactations', fn($r) => [
            'id'                   => $r->lactation_id,
            'animal_id'            => $r->cow_id,
            'lactation_number'     => $r->lactation_number,
            'total_production'     => $r->total_production,
            'days_recorded'        => $r->days_recorded,
            'avg_daily_production' => $r->avg_daily_production,
            'start_date'           => $this->date($r->start_date),
            'end_date'             => $this->date($r->end_date),
            'created_at'           => $this->date($r->created_at) ?? now(),
            'updated_at'           => $this->date($r->created_at) ?? now(),
        ], 'lactation_id');

        // --- Transactions ---
        $old->table('transactions')->orderBy('id')->chunk(500, function ($rows) use ($known, $adminId) {
            DB::table('transactions')->insert($rows->map(fn($r) => [
                'id'            => $r->id,
                'date' => $this->date($r->date)
    ?? $this->date($r->created_at)
    ?? now()->toDateString(),
                'type'          => $r->type,
                'category_id'   => $known[$r->category] ?? null,
                'category_name' => $r->category,
                'description'   => $r->description,
                'units'         => ($r->units !== null && $r->units > 0) ? $r->units : null,
                'unit_cost'     => $r->unit_cost,
                'amount'        => $r->amount,
                'user_id'       => $adminId,
                'created_at'    => $this->date($r->created_at) ?? now(),
                'updated_at'    => $this->date($r->created_at) ?? now(),
            ])->all());
        });
        $this->info('Imported transactions → transactions');

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->report($old);
        return self::SUCCESS;
    }

    private function copy($old, string $from, string $to, \Closure $map, string $orderBy = 'id'): void
    {
        $old->table($from)->orderBy($orderBy)->chunk(500, function ($rows) use ($to, $map) {
            DB::table($to)->insert($rows->map($map)->map(fn($r) => (array) $r)->all());
        });
        $this->info("Imported {$from} → {$to}");
    }

    private function date($value)
{
    if ($value === null) return null;
    $s = trim((string) $value);
    if ($s === '') return null;

    // Accept only YYYY-MM-DD where every part is a real date component
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
        [$y, $mo, $d] = [(int)$m[1], (int)$m[2], (int)$m[3]];
        if ($y >= 1900 && checkdate($mo, $d, $y)) {
            return $s;
        }
    }
    return null; // anything else: zero month/day, malformed, timestamp string, etc.
}

    private function report($old): void
    {
        $this->table(['Table', 'Old', 'New'], [
            ['cows → animals',             $old->table('cows')->count(),           DB::table('animals')->count()],
            ['milkrecords → milk_records', $old->table('milkrecords')->count(),    DB::table('milk_records')->count()],
            ['milk sold (litres)',         $old->table('dailymilksold')->sum('total_milk_sold'), DB::table('milk_sales')->sum('litres')],
        ]);

        $orphans = DB::table('milk_records')
            ->leftJoin('animals', 'animals.id', '=', 'milk_records.animal_id')
            ->whereNull('animals.id')->count();
        $this->warn("Milk records pointing to missing animals: {$orphans}");

        $novOld = fn() => $old->table('transactions')->whereBetween('date', ['2026-11-01', '2026-11-30']);
        $novNew = fn() => DB::table('transactions')->whereBetween('date', ['2026-11-01', '2026-11-30']);

        $this->table(['Check (Nov 2026)', 'Old', 'New'], [
            ['Expenses',
                $novOld()->where('type', 'Expense')->sum('amount'),
                $novNew()->where('type', 'Expense')->sum('amount')],
            ['Owner funding',
                $novOld()->where('category', 'Owner Funding')->sum('amount'),
                $novNew()->where('category_name', 'Owner Funding')->sum('amount')],
        ]);
    }
}
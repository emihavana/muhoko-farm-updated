<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Categories
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 50);
            $t->enum('type', ['Money In', 'Sales', 'Expense']);
            $t->string('pnl_category', 100);
            $t->timestamps();
        });

        // 2. Animals (was: cows)
        Schema::create('animals', function (Blueprint $t) {
            $t->id();
            $t->string('tag', 50)->unique();
            $t->string('name', 100)->nullable();
            $t->date('dob')->nullable();
            $t->string('breed', 50)->nullable();
            $t->decimal('pedigree_percent', 5, 2)->default(0);
            $t->unsignedBigInteger('dam_id')->nullable()->index();
            $t->unsignedBigInteger('sire_id')->nullable()->index();
            $t->unsignedInteger('lactation_number')->default(0);
            $t->date('last_calving')->nullable();
            $t->string('status', 50)->default('Active')->index();
            $t->date('dry_start_date')->nullable();
            $t->date('expected_calving_date')->nullable();
            $t->text('pregnancy_notes')->nullable();
            $t->timestamps();
        });

        // 3. Animal pictures (was: cow_pictures)
        Schema::create('animal_pictures', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('animal_id')->index();
            $t->string('path');
            $t->string('thumbnail_path', 500)->nullable();
            $t->string('name', 100);
            $t->boolean('is_primary')->default(false);
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // 4. Milk records (was: milkrecords)
        Schema::create('milk_records', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('animal_id');
            $t->decimal('litres', 5, 2);
            $t->date('record_date');
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['animal_id', 'record_date']);
            $t->index('record_date');
        });

        // 5. Milk sales (was: dailymilksold)
        Schema::create('milk_sales', function (Blueprint $t) {
            $t->id();
            $t->date('sold_date')->unique();
            $t->decimal('litres', 10, 2);
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // 6. Health records (was: healthrecords)
        Schema::create('health_records', function (Blueprint $t) {
            $t->id();
            $t->date('visit_date');
            $t->string('vet_name');
            $t->string('reason')->index();   // Insemination, Calving, Sickness...
            $t->unsignedBigInteger('animal_id')->nullable()->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        // 7. Lactations (was: lactationhistory)
        Schema::create('lactations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('animal_id')->index();
            $t->unsignedInteger('lactation_number');
            $t->decimal('total_production', 10, 2)->default(0);
            $t->unsignedInteger('days_recorded')->default(0);
            $t->decimal('avg_daily_production', 10, 2)->default(0);
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->timestamps();
        });

        // 8. Transactions — matches your REAL old schema
        Schema::create('transactions', function (Blueprint $t) {
            $t->id();
            $t->date('date')->index();
            $t->enum('type', ['Money In', 'Sales', 'Expense'])->index();
            $t->unsignedBigInteger('category_id')->nullable()->index();
            $t->string('category_name', 50);        // original text, kept for safety
            $t->text('description')->nullable();
            $t->decimal('units', 10, 2)->nullable();
            $t->decimal('unit_cost', 10, 2)->nullable();
            $t->decimal('amount', 10, 2);
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('lactations');
        Schema::dropIfExists('health_records');
        Schema::dropIfExists('milk_sales');
        Schema::dropIfExists('milk_records');
        Schema::dropIfExists('animal_pictures');
        Schema::dropIfExists('animals');
        Schema::dropIfExists('categories');
    }
};
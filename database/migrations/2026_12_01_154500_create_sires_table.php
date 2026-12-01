<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sires', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('breed', 50)->nullable();
            $table->string('bull_code', 50)->nullable()->index();
            $table->text('notes')->nullable();
            $table->decimal('pedigree_percent', 5, 2)->nullable();
            $table->boolean('sample_flag')->nullable()->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sires');
    }
};

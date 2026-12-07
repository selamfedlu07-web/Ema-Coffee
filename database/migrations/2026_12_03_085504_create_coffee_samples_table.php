<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coffee_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('sample_code')->unique(); // e.g., CS-2026-001
            $table->string('origin');                // country/region
            $table->string('variety')->nullable();   // Arabica, Robusta, etc.
            $table->string('process')->nullable();   // Washed, Natural, Honey
            $table->year('harvest_year')->nullable();
            $table->decimal('moisture_content', 5, 2)->nullable();
            $table->decimal('screen_size', 5, 2)->nullable();
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'graded', 'rejected'])->default('pending');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coffee_samples');
    }
};

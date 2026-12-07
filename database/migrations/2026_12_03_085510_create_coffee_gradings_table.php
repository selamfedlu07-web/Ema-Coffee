<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coffee_gradings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coffee_sample_id')->constrained()->cascadeOnDelete();
            $table->foreignId('graded_by')->constrained('users')->cascadeOnDelete();

            // Grade outcome G1 / G2 / G3
            $table->enum('grade', ['G1', 'G2', 'G3']);

            // SCA Cupping scores (each 0-10, one decimal)
            $table->decimal('fragrance_aroma', 4, 2)->default(0);
            $table->decimal('flavor',          4, 2)->default(0);
            $table->decimal('aftertaste',      4, 2)->default(0);
            $table->decimal('acidity',         4, 2)->default(0);
            $table->decimal('body',            4, 2)->default(0);
            $table->decimal('balance',         4, 2)->default(0);
            $table->decimal('uniformity',      4, 2)->default(0);
            $table->decimal('clean_cup',       4, 2)->default(0);
            $table->decimal('sweetness',       4, 2)->default(0);
            $table->decimal('overall',         4, 2)->default(0);

            // Defects
            $table->unsignedTinyInteger('defects_category_one')->default(0); // × 4
            $table->unsignedTinyInteger('defects_category_two')->default(0); // × 2

            // Computed totals (stored for quick retrieval)
            $table->decimal('total_score',     6, 2)->default(0);
            $table->decimal('final_score',     6, 2)->default(0); // total - defect penalty

            $table->text('cupper_notes')->nullable();
            $table->date('cupping_date');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['coffee_sample_id', 'grade']);
            $table->index(['graded_by', 'cupping_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coffee_gradings');
    }
};

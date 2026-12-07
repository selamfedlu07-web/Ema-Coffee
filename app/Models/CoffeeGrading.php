<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CoffeeGrading extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'coffee_sample_id',
        'graded_by',
        'grade',
        'fragrance_aroma',
        'flavor',
        'aftertaste',
        'acidity',
        'body',
        'balance',
        'uniformity',
        'clean_cup',
        'sweetness',
        'overall',
        'defects_category_one',
        'defects_category_two',
        'total_score',
        'final_score',
        'cupper_notes',
        'cupping_date',
    ];

    protected $casts = [
        'fragrance_aroma' => 'decimal:2',
        'flavor' => 'decimal:2',
        'aftertaste' => 'decimal:2',
        'acidity' => 'decimal:2',
        'body' => 'decimal:2',
        'balance' => 'decimal:2',
        'uniformity' => 'decimal:2',
        'clean_cup' => 'decimal:2',
        'sweetness' => 'decimal:2',
        'overall' => 'decimal:2',
        'total_score' => 'decimal:2',
        'final_score' => 'decimal:2',
        'cupping_date' => 'date',
    ];

    public function sample(): BelongsTo
    {
        return $this->belongsTo(CoffeeSample::class, 'coffee_sample_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($grading) {
            $grading->computeScores();
        });
    }

    public function computeScores(): void
    {
        $this->total_score = 
            $this->fragrance_aroma +
            $this->flavor +
            $this->aftertaste +
            $this->acidity +
            $this->body +
            $this->balance +
            $this->uniformity +
            $this->clean_cup +
            $this->sweetness +
            $this->overall;

        $defectsPenalty = ($this->defects_category_one * 4) + ($this->defects_category_two * 2);
        $this->final_score = $this->total_score - $defectsPenalty;

        // Auto-grade based on final score
        if (! $this->grade) {
            $this->grade = $this->determineGrade($this->final_score);
        }
    }

    public function determineGrade(float $score): string
    {
        if ($score >= 85) {
            return 'G1';
        } elseif ($score >= 80) {
            return 'G2';
        } else {
            return 'G3';
        }
    }

    public function getScoreBreakdownAttribute(): array
    {
        return [
            'fragrance_aroma' => (float) $this->fragrance_aroma,
            'flavor' => (float) $this->flavor,
            'aftertaste' => (float) $this->aftertaste,
            'acidity' => (float) $this->acidity,
            'body' => (float) $this->body,
            'balance' => (float) $this->balance,
            'uniformity' => (float) $this->uniformity,
            'clean_cup' => (float) $this->clean_cup,
            'sweetness' => (float) $this->sweetness,
            'overall' => (float) $this->overall,
        ];
    }
}

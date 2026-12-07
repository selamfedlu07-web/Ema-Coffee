<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CoffeeSample extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'created_by',
        'sample_code',
        'origin',
        'variety',
        'process',
        'harvest_year',
        'moisture_content',
        'screen_size',
        'weight_kg',
        'notes',
        'status',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected $casts = [
        'harvest_year' => 'integer',
        'moisture_content' => 'decimal:2',
        'screen_size' => 'decimal:2',
        'weight_kg' => 'decimal:2',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function gradings(): HasMany
    {
        return $this->hasMany(CoffeeGrading::class);
    }

    public function latestGrading()
    {
        return $this->hasOne(CoffeeGrading::class)->latestOfMany();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($sample) {
            if (! $sample->sample_code) {
                $sample->sample_code = static::generateSampleCode();
            }
        });
    }

    public static function generateSampleCode(): string
    {
        $year = now()->year;
        $lastSample = static::whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = $lastSample ? ((int) substr($lastSample->sample_code, -3)) + 1 : 1;

        return sprintf('CS-%d-%03d', $year, $nextNumber);
    }
}

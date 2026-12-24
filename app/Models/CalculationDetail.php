<?php

namespace App\Models;

use Database\Factories\CalculationDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculationDetail extends Model
{
    /** @use HasFactory<CalculationDetailFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'calculation_id',
        'cost_component_id',
        'amount',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(Calculation::class);
    }

    public function costComponent(): BelongsTo
    {
        return $this->belongsTo(CostComponent::class);
    }
}

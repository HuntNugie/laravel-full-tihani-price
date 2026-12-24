<?php

namespace App\Models;

use Database\Factories\CalculationTaxFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculationTax extends Model
{
    /** @use HasFactory<CalculationTaxFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'calculation_id',
        'tax_type',
        'scenario',
        'status',
        'tax_base_amount',
        'dpp_factor_numerator',
        'dpp_factor_denominator',
        'tax_rate',
        'tax_amount',
        'simulated_total_amount',
        'parameter_notes',
        'regulation_reference',
        'simulation_disclaimer',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tax_base_amount' => 'decimal:2',
            'dpp_factor_numerator' => 'integer',
            'dpp_factor_denominator' => 'integer',
            'tax_rate' => 'decimal:4',
            'tax_amount' => 'decimal:2',
            'simulated_total_amount' => 'decimal:2',
        ];
    }

    public function dppFactorLabel(): string
    {
        if ($this->dpp_factor_numerator && $this->dpp_factor_denominator) {
            return "{$this->dpp_factor_numerator}/{$this->dpp_factor_denominator}";
        }

        return '—';
    }

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(Calculation::class);
    }
}

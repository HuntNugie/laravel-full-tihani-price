<?php

namespace App\Models;

use Database\Factories\CostComponentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CostComponent extends Model
{
    /** @use HasFactory<CostComponentFactory> */
    use HasFactory;

    public const TYPE_PROCUREMENT = 'procurement';

    public const TYPE_OPERATIONAL = 'operational';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_PROCUREMENT,
        self::TYPE_OPERATIONAL,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'description',
    ];

    public function calculationDetails(): HasMany
    {
        return $this->hasMany(CalculationDetail::class);
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_PROCUREMENT => 'Biaya Pengadaan',
            self::TYPE_OPERATIONAL => 'Biaya Operasional',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->type] ?? $this->type;
    }
}

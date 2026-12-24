<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Master Produk hanya menyimpan identitas produk (tanpa modal, kuantitas, atau hasil kalkulasi).
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'category_id',
        'unit_id',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function calculation(): HasOne
    {
        return $this->hasOne(Calculation::class);
    }

    public static function generateNextCode(): string
    {
        $maxSequence = 0;

        $existingCodes = static::query()
            ->whereNotNull('code')
            ->where('code', 'like', 'PRD-%')
            ->pluck('code');

        foreach ($existingCodes as $code) {
            if (preg_match('/^PRD-(\d+)$/', (string) $code, $matches) === 1) {
                $seq = (int) $matches[1];
                if ($seq > $maxSequence) {
                    $maxSequence = $seq;
                }
            }
        }

        $next = $maxSequence + 1;

        do {
            $candidate = 'PRD-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (static::query()->where('code', $candidate)->exists());

        return $candidate;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscountRule extends Model
{
    protected $fillable = [
        'merchant_id',
        'min_days',
        'max_days',
        'discount_pct',
        'min_price_floor',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_pct' => 'decimal:2',
            'min_price_floor' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}

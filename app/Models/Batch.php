<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Batch extends Model
{
    public const STATUS_NORMAL = 'normal';

    public const STATUS_WARNING = 'warning';

    public const STATUS_CRITICAL = 'critical';

    public const STATUS_CLEARANCE = 'clearance';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_SOLD = 'sold';

    public const STATUS_WASTED = 'wasted';

    protected $fillable = [
        'product_id',
        'lot_number',
        'qty_available',
        'cost_price',
        'normal_price',
        'clearance_price',
        'expiry_date',
        'status',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'received_at' => 'datetime',
            'qty_available' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'normal_price' => 'decimal:2',
            'clearance_price' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Sisa hari menuju kedaluwarsa. Nilai turunan, tidak disimpan di kolom.
     */
    public function daysLeft(): int
    {
        return (int) Carbon::today()->diffInDays($this->expiry_date, false);
    }

    /**
     * Status dihitung dari sisa hari, bukan diinput manual.
     */
    public static function statusFromDaysLeft(int $daysLeft): string
    {
        return match (true) {
            $daysLeft < 0 => self::STATUS_EXPIRED,
            $daysLeft <= 1 => self::STATUS_CRITICAL,
            $daysLeft <= 3 => self::STATUS_CRITICAL,
            $daysLeft <= 7 => self::STATUS_WARNING,
            default => self::STATUS_NORMAL,
        };
    }

    public function scopeSortedByExpiry($query)
    {
        return $query->orderBy('expiry_date');
    }

    /**
     * Scope untuk produk clearance yang sah dijual (PBI-05 & PBI-06 zero-tolerance).
     */
    public function scopeClearance($query)
    {
        return $query->where('status', self::STATUS_CLEARANCE)
            ->where('qty_available', '>', 0)
            ->whereDate('expiry_date', '>=', Carbon::today())
            ->whereNotNull('clearance_price');
    }

    /**
     * Cek apakah batch sudah melewati batas kedaluwarsa (PBI-06).
     */
    public function isExpired(): bool
    {
        return $this->daysLeft() < 0 || $this->status === self::STATUS_EXPIRED;
    }

    /**
     * Hitung persentase potongan harga dari harga normal ke harga clearance.
     */
    public function discountPercentage(): float
    {
        if (! $this->clearance_price || (float) $this->normal_price <= 0) {
            return 0.0;
        }

        $discount = ((float) $this->normal_price - (float) $this->clearance_price) / (float) $this->normal_price * 100;

        return max(0.0, round($discount));
    }
}

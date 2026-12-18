<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Batch extends Model
{
    public const STATUS_NORMAL    = 'normal';
    public const STATUS_WARNING   = 'warning';
    public const STATUS_CRITICAL  = 'critical';
    public const STATUS_CLEARANCE = 'clearance';
    public const STATUS_EXPIRED   = 'expired';
    public const STATUS_SOLD      = 'sold';
    public const STATUS_WASTED    = 'wasted';

    protected $fillable = [
        'product_id',
        'lot_number',
        'manufacturer_lot',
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
            'expiry_date'     => 'date',
            'received_at'     => 'datetime',
            'qty_available'   => 'decimal:2',
            'cost_price'      => 'decimal:2',
            'normal_price'    => 'decimal:2',
            'clearance_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Nomor batch adalah identitas tetap (TD-09): dipakai FEFO, notifikasi, dan riwayat pesanan.
        static::updating(function (Batch $batch) {
            if ($batch->isDirty('lot_number')) {
                throw new \LogicException("Nomor batch {$batch->getOriginal('lot_number')} tidak boleh diubah.");
            }
        });
    }

    // ── Relasi ───────────────────────────────────────────────────────────────

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // ── Computed helpers ─────────────────────────────────────────────────────

    /**
     * Sisa hari menuju kedaluwarsa, dihitung dari tengah malam hari ini (zona Asia/Jakarta).
     * Nilai negatif berarti sudah melewati tanggal kedaluwarsa.
     */
    public function daysLeft(): int
    {
        return (int) Carbon::today('Asia/Jakarta')->diffInDays($this->expiry_date, false);
    }

    /**
     * Status batch berdasarkan sisa hari — tanpa mempertimbangkan diskon.
     * DiscountEngine yang akan menentukan kapan status berubah ke 'clearance'.
     *
     * Perbaikan: kode lama memiliki dua case <= 3 (critical). Kode ini memisahkan:
     *   - <= 1 → critical
     *   - <= 3 → critical  (sama, tapi eksplisit)
     *   - <= 7 → warning
     *   - else → normal
     */
    public static function statusFromDaysLeft(int $daysLeft): string
    {
        return match (true) {
            $daysLeft < 0  => self::STATUS_EXPIRED,
            $daysLeft <= 3 => self::STATUS_CRITICAL,
            $daysLeft <= 7 => self::STATUS_WARNING,
            default        => self::STATUS_NORMAL,
        };
    }

    /**
     * Tingkat masa simpan (normal/warning/critical/expired) murni dari sisa hari (PBI-01).
     * Terpisah dari kolom `status`, yang bisa bernilai 'clearance' setelah dievaluasi DiscountEngine.
     */
    public function shelfLifeLevel(): string
    {
        return self::statusFromDaysLeft($this->daysLeft());
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    /**
     * Scope: urutkan berdasarkan tanggal kedaluwarsa terdekat (FEFO-aware).
     */
    public function scopeSortedByExpiry($query)
    {
        return $query->orderBy('expiry_date');
    }

    /**
     * Scope untuk produk clearance yang sah dijual (PBI-05 & PBI-06 zero-tolerance).
     *
     * Kriteria (AND semua):
     *   - status = 'clearance'          : sudah dievaluasi & didiskon DiscountEngine
     *   - qty_available > 0             : masih ada stok
     *   - expiry_date >= hari ini       : belum kedaluwarsa (zero-tolerance PBI-06)
     *   - clearance_price IS NOT NULL   : harga sudah dihitung
     */
    public function scopeClearance($query)
    {
        return $query
            ->where('status', self::STATUS_CLEARANCE)
            ->where('qty_available', '>', 0)
            ->whereDate('expiry_date', '>=', Carbon::today('Asia/Jakarta'))
            ->whereNotNull('clearance_price')
            ->whereHas('product.merchant', fn ($mq) => $mq->where('verification_status', Merchant::STATUS_VERIFIED));
    }

    /**
     * Scope: hanya batch yang masih aktif (bukan expired/sold/wasted).
     */
    public function scopeActive($query)
    {
        return $query->whereNotIn('status', [
            self::STATUS_EXPIRED,
            self::STATUS_SOLD,
            self::STATUS_WASTED,
        ]);
    }

    // ── Status helpers ────────────────────────────────────────────────────────

    /**
     * Cek apakah batch sudah melewati batas kedaluwarsa (PBI-06).
     * Memeriksa dari dua sisi: kolom status DAN kalkulasi hari aktual.
     */
    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED
            || $this->daysLeft() < 0;
    }

    /**
     * Hitung persentase potongan harga dari harga normal ke harga clearance.
     * Dipakai di tampilan badge "Hemat X%".
     */
    public function discountPercentage(): float
    {
        if (! $this->clearance_price || (float) $this->normal_price <= 0) {
            return 0.0;
        }

        $discount = ((float) $this->normal_price - (float) $this->clearance_price)
            / (float) $this->normal_price * 100;

        return max(0.0, round($discount));
    }
}

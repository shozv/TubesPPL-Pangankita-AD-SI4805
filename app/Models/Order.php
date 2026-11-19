<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Order extends Model
{
    public const STATUS_PENDING_PAYMENT = 'pending_payment';

    public const STATUS_PAID = 'paid';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_DISPUTED = 'disputed';

    protected $fillable = [
        'user_id',
        'merchant_id',
        'status',
        'cancellation_reason',
        'pickup_method',
        'shipping_fee',
        'service_fee',
        'pickup_code',
        'code_type',
        'note',
        'expires_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
            'shipping_fee' => 'decimal:2',
            'service_fee' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(Dispute::class);
    }

    /**
     * Subtotal item + biaya. Nilai turunan, tidak disimpan.
     */
    public function totalAmount(): float
    {
        $items = $this->items->sum(fn ($item) => (float) $item->unit_price * (float) $item->qty);

        return $items + (float) $this->shipping_fee + (float) $this->service_fee;
    }

    // ── Helper status & PBI-11 ───────────────────────────────────────────────

    public function isPendingPayment(): bool
    {
        return $this->status === self::STATUS_PENDING_PAYMENT;
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Cek apakah pesanan pending_payment sudah melewati batas waktu pembayaran.
     */
    public function isExpired(?Carbon $now = null): bool
    {
        if ($this->status !== self::STATUS_PENDING_PAYMENT || empty($this->expires_at)) {
            return false;
        }

        $now = $now ?? Carbon::now('Asia/Jakarta');

        return $this->expires_at->lte($now);
    }

    /**
     * Sisa detik batas waktu pembayaran (0 jika sudah habis atau bukan pending).
     */
    public function remainingSeconds(?Carbon $now = null): int
    {
        if ($this->status !== self::STATUS_PENDING_PAYMENT || empty($this->expires_at)) {
            return 0;
        }

        $now = $now ?? Carbon::now('Asia/Jakarta');

        return max(0, (int) $now->diffInSeconds($this->expires_at, false));
    }

    /**
     * Format nomor order ala mockup PanganKita (#PK-YYYYMMDD-XXXX).
     */
    public function formattedOrderNumber(): string
    {
        $datePart = $this->created_at ? $this->created_at->format('Ymd') : date('Ymd');

        return sprintf('#PK-%s-%04d', $datePart, $this->id);
    }

    /**
     * Menampilkan alasan pembatalan yang ramah pengguna.
     */
    public function cancellationReasonDisplay(): string
    {
        return $this->cancellation_reason
            ?: ($this->note ?: 'Batas waktu pembayaran habis (Auto-cancel timeout)');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    /**
     * Scope untuk pesanan pending_payment yang telah melewati batas expires_at (SKF-11 / PBI-11).
     */
    public function scopeExpiredPendingPayment($query, ?Carbon $now = null)
    {
        $now = $now ?? Carbon::now('Asia/Jakarta');

        return $query->where('status', self::STATUS_PENDING_PAYMENT)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now);
    }
}

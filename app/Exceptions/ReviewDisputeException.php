<?php

namespace App\Exceptions;

use App\Models\Order;
use RuntimeException;

/**
 * Exception bisnis untuk validasi kelayakan ulasan dan pengajuan dispute (PBI-12 / SKF-15).
 */
class ReviewDisputeException extends RuntimeException
{
    public const NOT_ORDER_OWNER = 'NOT_ORDER_OWNER';

    public const ORDER_NOT_COMPLETED = 'ORDER_NOT_COMPLETED';

    public const REVIEW_ALREADY_EXISTS = 'REVIEW_ALREADY_EXISTS';

    public const DISPUTE_ALREADY_EXISTS = 'DISPUTE_ALREADY_EXISTS';

    public const DISPUTE_ALREADY_FINALIZED = 'DISPUTE_ALREADY_FINALIZED';

    public const INVALID_DISPUTE_STATUS = 'INVALID_DISPUTE_STATUS';

    public const INVALID_RATING = 'INVALID_RATING';

    public const EMPTY_DISPUTE_REASON = 'EMPTY_DISPUTE_REASON';

    public const EMPTY_ADMIN_NOTE = 'EMPTY_ADMIN_NOTE';

    public const ADMIN_ROLE_REQUIRED = 'ADMIN_ROLE_REQUIRED';

    public function __construct(
        string $message,
        protected string $errorCode,
        protected int $statusCode = 422
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public static function notOrderOwner(): self
    {
        return new self(
            'Anda tidak memiliki hak akses untuk memproses pesanan ini.',
            self::NOT_ORDER_OWNER,
            403
        );
    }

    public static function orderNotCompletedForReview(string $currentStatus): self
    {
        $label = self::statusLabel($currentStatus);

        return new self(
            "Ulasan hanya dapat dikirim untuk pesanan yang sudah selesai (status saat ini: {$label}).",
            self::ORDER_NOT_COMPLETED,
            422
        );
    }

    public static function orderNotCompletedForDispute(string $currentStatus): self
    {
        $label = self::statusLabel($currentStatus);

        return new self(
            "Pengajuan dispute hanya dapat dilakukan untuk pesanan yang sudah selesai (status saat ini: {$label}).",
            self::ORDER_NOT_COMPLETED,
            422
        );
    }

    public static function reviewAlreadyExists(): self
    {
        return new self(
            'Pesanan ini sudah memiliki ulasan. Setiap pesanan hanya dapat diulas satu kali.',
            self::REVIEW_ALREADY_EXISTS,
            422
        );
    }

    public static function disputeAlreadyExists(): self
    {
        return new self(
            'Pesanan ini sudah memiliki pengajuan dispute. Setiap pesanan hanya dapat diajukan dispute satu kali.',
            self::DISPUTE_ALREADY_EXISTS,
            422
        );
    }

    public static function disputeAlreadyFinalized(string $currentStatus): self
    {
        $label = match ($currentStatus) {
            'resolved' => 'disetujui (resolved)',
            'rejected' => 'ditolak (rejected)',
            default => $currentStatus,
        };

        return new self(
            "Dispute ini sudah diputuskan sebelumnya dengan status {$label} dan tidak dapat diubah lagi.",
            self::DISPUTE_ALREADY_FINALIZED,
            422
        );
    }

    public static function invalidDisputeStatus(): self
    {
        return new self(
            'Status keputusan dispute harus berupa resolved atau rejected.',
            self::INVALID_DISPUTE_STATUS,
            422
        );
    }

    public static function invalidRating(): self
    {
        return new self(
            'Rating harus berada di antara 1 sampai 5.',
            self::INVALID_RATING,
            422
        );
    }

    public static function emptyDisputeReason(): self
    {
        return new self(
            'Alasan pengajuan dispute wajib diisi.',
            self::EMPTY_DISPUTE_REASON,
            422
        );
    }

    public static function emptyAdminNote(): self
    {
        return new self(
            'Catatan keputusan admin wajib diisi.',
            self::EMPTY_ADMIN_NOTE,
            422
        );
    }

    public static function adminRoleRequired(): self
    {
        return new self(
            'Hanya Admin yang berwenang memoderasi dan memutuskan dispute.',
            self::ADMIN_ROLE_REQUIRED,
            403
        );
    }

    private static function statusLabel(string $status): string
    {
        return match ($status) {
            Order::STATUS_PENDING_PAYMENT => 'menunggu pembayaran (pending_payment)',
            Order::STATUS_PAID => 'sudah dibayar (paid)',
            Order::STATUS_COMPLETED => 'selesai (completed)',
            Order::STATUS_CANCELLED => 'dibatalkan (cancelled)',
            Order::STATUS_DISPUTED => 'dalam sengketa (disputed)',
            default => $status,
        };
    }
}

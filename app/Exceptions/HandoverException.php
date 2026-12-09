<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception bisnis untuk alur penerbitan dan validasi kode serah terima (PBI-10 / SKF-10).
 */
class HandoverException extends RuntimeException
{
    public const CODE_NOT_FOUND = 'PICKUP_CODE_NOT_FOUND';

    public const CODE_EXPIRED = 'PICKUP_CODE_EXPIRED';

    public const MERCHANT_MISMATCH = 'MERCHANT_MISMATCH';

    public const ORDER_MISMATCH = 'ORDER_MISMATCH';

    public const ORDER_NOT_PAID = 'ORDER_NOT_PAID';

    public const ALREADY_COMPLETED = 'ORDER_ALREADY_COMPLETED';

    public const INVALID_CODE_TYPE = 'INVALID_CODE_TYPE';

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

    public static function codeNotFound(): self
    {
        return new self(
            'Kode serah terima tidak valid atau tidak ditemukan.',
            self::CODE_NOT_FOUND,
            422
        );
    }

    public static function codeExpired(): self
    {
        return new self(
            'Kode serah terima sudah kedaluwarsa dan tidak dapat digunakan lagi.',
            self::CODE_EXPIRED,
            422
        );
    }

    public static function merchantMismatch(): self
    {
        return new self(
            'Kode serah terima ini bukan milik toko Anda.',
            self::MERCHANT_MISMATCH,
            403
        );
    }

    public static function orderMismatch(): self
    {
        return new self(
            'Kode serah terima tidak sesuai dengan pesanan yang dipilih.',
            self::ORDER_MISMATCH,
            422
        );
    }

    public static function orderNotPaid(string $currentStatus): self
    {
        $label = match ($currentStatus) {
            'pending_payment' => 'menunggu pembayaran (pending_payment)',
            'cancelled'       => 'dibatalkan (cancelled)',
            'disputed'        => 'dalam sengketa (disputed)',
            'completed'       => 'sudah selesai (completed)',
            default           => $currentStatus,
        };

        return new self(
            "Pesanan belum siap untuk serah terima karena berstatus {$label}.",
            self::ORDER_NOT_PAID,
            422
        );
    }

    public static function alreadyCompleted(): self
    {
        return new self(
            'Kode serah terima sudah dipakai karena pesanan telah selesai.',
            self::ALREADY_COMPLETED,
            422
        );
    }

    public static function invalidCodeType(): self
    {
        return new self(
            'Tipe kode serah terima harus berupa qr atau otp.',
            self::INVALID_CODE_TYPE,
            422
        );
    }
}

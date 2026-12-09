<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Notification;

/**
 * PBI-03 — pembuatan notifikasi peringatan dini kedaluwarsa.
 *
 * Aturan yang dipakai (lihat docs/DECISIONS-DISKON.md dan dokumen PBI-03):
 *  - notifikasi dibuat tepat pada H-7, H-3, dan H-1
 *  - satu batch hanya punya satu notifikasi per tingkat, walau job dijalankan berkali-kali
 *  - batch yang sudah lewat tanggal atau stoknya habis tidak mendapat peringatan baru
 */
class ExpiryNotificationService
{
    /** Sisa hari => tipe notifikasi. */
    public const THRESHOLDS = [
        7 => 'expiry_h7',
        3 => 'expiry_h3',
        1 => 'expiry_h1',
    ];

    /** Tipe notifikasi untuk sisa hari tertentu, atau null kalau bukan hari peringatan. */
    public function typeForDaysLeft(int $daysLeft): ?string
    {
        return self::THRESHOLDS[$daysLeft] ?? null;
    }

    /**
     * Buat notifikasi kalau batch sedang berada di salah satu hari peringatan.
     * Mengembalikan notifikasi yang dibuat, atau null kalau tidak ada yang baru.
     */
    public function notifyFor(Batch $batch): ?Notification
    {
        $daysLeft = $batch->daysLeft();
        $type = $this->typeForDaysLeft($daysLeft);

        if ($type === null || (float) $batch->qty_available <= 0) {
            return null;
        }

        $batch->loadMissing('product.merchant');

        $merchantUser = $batch->product?->merchant?->user;
        if ($merchantUser === null) {
            return null;
        }

        // Idempoten: job harian boleh dijalankan berkali-kali tanpa membuat notifikasi ganda.
        return Notification::firstOrCreate(
            [
                'user_id' => $merchantUser->id,
                'batch_id' => $batch->id,
                'type' => $type,
            ],
            [
                'title' => sprintf('%s tersisa H-%d', $batch->product->name, $daysLeft),
                'body' => sprintf(
                    'Batch %s (%s) kedaluwarsa %s. Sisa %d hari.',
                    $batch->lot_number,
                    $batch->product->name,
                    $batch->expiry_date->format('d M Y'),
                    $daysLeft,
                ),
                'is_read' => false,
            ]
        );
    }
}

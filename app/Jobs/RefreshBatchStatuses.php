<?php

namespace App\Jobs;

use App\Models\Batch;
use App\Services\ExpiryNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * PBI-03 — menyegarkan status seluruh batch lalu membuat notifikasi H-7/H-3/H-1.
 *
 * Dijalankan scheduler setiap hari lewat command `batches:refresh-status` (00:05 WIB),
 * sesudah `clearance:process` (00:01 WIB, PBI-05 & PBI-06).
 *
 * PENTING: Job ini TIDAK boleh menimpa status 'clearance' menjadi 'warning'/'critical',
 * karena status clearance sudah ditetapkan oleh DiscountEngine. Batch dengan status
 * clearance berarti sudah masuk katalog Pangan Clearance; mengubah statusnya akan
 * mengeluarkan batch dari katalog publik secara tidak sengaja.
 *
 * Hanya status expired & sold yang diizinkan menimpa clearance (keduanya bersifat final).
 */
class RefreshBatchStatuses implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * Status yang bersifat final dan tidak boleh ditimpa oleh job ini.
     * Kecuali expired dan sold yang memang harus selalu menang.
     */
    private const CLEARANCE_SAFE_SKIP = [
        Batch::STATUS_CLEARANCE,
    ];

    public function handle(ExpiryNotificationService $notifier): void
    {
        Batch::query()
            ->with('product.merchant')
            // Sold dan wasted bersifat final, sama seperti DiscountEngine::processAllBatches().
            ->whereNotIn('status', [Batch::STATUS_SOLD, Batch::STATUS_WASTED])
            ->chunkById(200, function ($batches) use ($notifier) {
                foreach ($batches as $batch) {
                    $daysLeft = $batch->daysLeft();

                    // Status expired & sold selalu menang, tidak peduli status lama
                    if ($daysLeft < 0) {
                        $newStatus = Batch::STATUS_EXPIRED;
                    } elseif ((float) $batch->qty_available <= 0) {
                        $newStatus = Batch::STATUS_SOLD;
                    } else {
                        // Jika batch sudah berstatus clearance (ditetapkan DiscountEngine pukul 00:01),
                        // biarkan apa adanya — jangan timpa dengan warning/critical/normal.
                        // DiscountEngine yang bertanggung jawab atas status clearance.
                        if (in_array($batch->status, self::CLEARANCE_SAFE_SKIP, true)) {
                            // Hanya kirim notifikasi, tidak ubah status
                            if ($daysLeft >= 0) {
                                $notifier->notifyFor($batch);
                            }
                            continue;
                        }

                        $newStatus = Batch::statusFromDaysLeft($daysLeft);
                    }

                    if ($batch->status !== $newStatus) {
                        $batch->update(['status' => $newStatus]);
                    }

                    // Batch yang sudah lewat tidak diberi peringatan baru.
                    if ($daysLeft >= 0) {
                        $notifier->notifyFor($batch);
                    }
                }
            });
    }
}

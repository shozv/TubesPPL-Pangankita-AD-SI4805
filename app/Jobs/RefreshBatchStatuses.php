<?php

namespace App\Jobs;

use App\Models\Batch;
use App\Services\ExpiryNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * PBI-03 — menyegarkan status seluruh batch lalu membuat notifikasi H-7/H-3/H-1.
 *
 * Dijalankan scheduler setiap hari lewat command `batches:refresh-status`.
 * Queue dipakai supaya pekerjaan ini tidak menahan request halaman.
 */
class RefreshBatchStatuses implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(ExpiryNotificationService $notifier): void
    {
        Batch::query()
            ->with('product.merchant')
            ->chunkById(200, function ($batches) use ($notifier) {
                foreach ($batches as $batch) {
                    $daysLeft = $batch->daysLeft();

                    if ($daysLeft < 0) {
                        $status = Batch::STATUS_EXPIRED;
                    } elseif ((float) $batch->qty_available <= 0) {
                        $status = Batch::STATUS_SOLD;
                    } else {
                        $status = Batch::statusFromDaysLeft($daysLeft);
                    }

                    if ($batch->status !== $status) {
                        $batch->update(['status' => $status]);
                    }

                    // Batch yang sudah lewat tidak diberi peringatan baru.
                    if ($daysLeft >= 0) {
                        $notifier->notifyFor($batch);
                    }
                }
            });
    }
}

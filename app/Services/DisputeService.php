<?php

namespace App\Services;

use App\Exceptions\ReviewDisputeException;
use App\Models\Dispute;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Service pengajuan dispute/komplain pembeli untuk pesanan selesai (PBI-12 / SKF-15).
 *
 * Bukti foto disimpan pada disk privat (`local` -> `storage/app/private`) mengikuti
 * pola penyimpanan dokumen sensitif PBI-13, dan dibersihkan otomatis bila transaksi DB gagal.
 */
class DisputeService
{
    public const EVIDENCE_DISK = 'local';

    public const EVIDENCE_DIRECTORY = 'dispute-evidences';

    public function __construct(
        protected ReviewDisputeEligibilityService $eligibilityService
    ) {}

    /**
     * Menyimpan pengajuan dispute pembeli secara atomik dengan penguncian baris order.
     *
     * @throws ReviewDisputeException
     */
    public function submitDispute(
        Order $order,
        User $buyer,
        string $reason,
        ?string $description = null,
        ?UploadedFile $evidence = null
    ): Dispute {
        $normalizedReason = trim($reason);
        if ($normalizedReason === '') {
            throw ReviewDisputeException::emptyDisputeReason();
        }

        $normalizedDescription = $description !== null ? trim($description) : null;
        if ($normalizedDescription === '') {
            $normalizedDescription = null;
        }

        $storedEvidencePath = null;

        try {
            return DB::transaction(function () use (
                $order,
                $buyer,
                $normalizedReason,
                $normalizedDescription,
                $evidence,
                &$storedEvidencePath
            ): Dispute {
                /** @var Order $lockedOrder */
                $lockedOrder = Order::query()
                    ->whereKey($order->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->eligibilityService->ensureCanDispute($lockedOrder, $buyer);

                if ($evidence !== null) {
                    $storedPath = $evidence->store(self::EVIDENCE_DIRECTORY, self::EVIDENCE_DISK);
                    if ($storedPath === false) {
                        throw new \RuntimeException('Gagal menyimpan berkas bukti foto dispute.');
                    }

                    $storedEvidencePath = $storedPath;
                }

                $dispute = Dispute::create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $buyer->id,
                    'merchant_id' => $lockedOrder->merchant_id,
                    'reason' => $normalizedReason,
                    'description' => $normalizedDescription,
                    'evidence_path' => $storedEvidencePath,
                    'status' => Dispute::STATUS_OPEN,
                ]);

                $dispute->load(['order', 'user', 'merchant']);

                Log::info(sprintf(
                    'PBI-12: Dispute #%d diajukan oleh user #%d untuk pesanan #%d (merchant #%d, bukti: %s).',
                    $dispute->id,
                    $buyer->id,
                    $lockedOrder->id,
                    $lockedOrder->merchant_id,
                    $storedEvidencePath !== null ? 'ada' : 'tidak ada'
                ));

                return $dispute;
            }, 3);
        } catch (\Throwable $e) {
            if ($storedEvidencePath !== null) {
                Storage::disk(self::EVIDENCE_DISK)->delete($storedEvidencePath);
            }

            if ($e instanceof QueryException && $this->isUniqueConstraintViolation($e)) {
                throw ReviewDisputeException::disputeAlreadyExists();
            }

            throw $e;
        }
    }

    /**
     * Memoderasi dispute berstatus `open` menjadi `resolved` atau `rejected` oleh Admin.
     *
     * Transisi status hanya diizinkan dari `open` ke `resolved`/`rejected` (sekali putus).
     * Jika `resolved`, status pesanan ditandai `disputed` agar konsisten dengan laporan PBI-14.
     *
     * @throws ReviewDisputeException
     */
    public function resolveDispute(
        Dispute $dispute,
        User $admin,
        string $status,
        string $adminNote,
        ?Carbon $now = null
    ): Dispute {
        if (! $admin->isAdmin()) {
            throw ReviewDisputeException::adminRoleRequired();
        }

        $normalizedStatus = strtolower(trim($status));
        if (! in_array($normalizedStatus, [Dispute::STATUS_RESOLVED, Dispute::STATUS_REJECTED], true)) {
            throw ReviewDisputeException::invalidDisputeStatus();
        }

        $normalizedNote = trim($adminNote);
        if ($normalizedNote === '') {
            throw ReviewDisputeException::emptyAdminNote();
        }

        $decidedAt = $now ?? Carbon::now('Asia/Jakarta');

        return DB::transaction(function () use ($dispute, $admin, $normalizedStatus, $normalizedNote, $decidedAt): Dispute {
            /** @var Dispute $lockedDispute */
            $lockedDispute = Dispute::query()
                ->whereKey($dispute->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedDispute->isOpen()) {
                throw ReviewDisputeException::disputeAlreadyFinalized($lockedDispute->status);
            }

            $lockedDispute->update([
                'status' => $normalizedStatus,
                'admin_note' => $normalizedNote,
                'resolved_at' => $decidedAt,
                'resolved_by' => $admin->id,
            ]);

            if ($normalizedStatus === Dispute::STATUS_RESOLVED) {
                Order::query()
                    ->whereKey($lockedDispute->order_id)
                    ->update(['status' => Order::STATUS_DISPUTED]);
            }

            $lockedDispute->load(['order.items.batch.product', 'order.merchant', 'user', 'merchant', 'resolver']);

            $this->sendModerationNotification($lockedDispute);

            Log::info(sprintf(
                'PBI-12: Dispute #%d (pesanan #%d) diputuskan menjadi "%s" oleh admin #%d.',
                $lockedDispute->id,
                $lockedDispute->order_id,
                $lockedDispute->status,
                $admin->id
            ));

            return $lockedDispute;
        }, 3);
    }

    /**
     * Mengirim notifikasi hasil moderasi dispute kepada pembeli tanpa menggagalkan transaksi utama.
     */
    protected function sendModerationNotification(Dispute $dispute): void
    {
        try {
            $isResolved = $dispute->isResolved();
            $orderNumber = $dispute->order?->formattedOrderNumber() ?? ('#'.$dispute->order_id);

            Notification::create([
                'user_id' => $dispute->user_id,
                'batch_id' => $dispute->order?->items->first()?->batch_id,
                'type' => 'dispute_'.$dispute->status.'_'.$dispute->id,
                'title' => $isResolved
                    ? 'Dispute Pesanan Disetujui Admin'
                    : 'Dispute Pesanan Ditolak Admin',
                'body' => sprintf(
                    'Pengajuan dispute untuk pesanan %s telah diputuskan (%s). Catatan Admin: %s',
                    $orderNumber,
                    $isResolved ? 'Disetujui / Resolved' : 'Ditolak / Rejected',
                    $dispute->admin_note ?? '-'
                ),
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning("PBI-12: Gagal mengirim notifikasi moderasi untuk dispute #{$dispute->id}: ".$e->getMessage());
        }
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? $e->getCode();

        return (string) $sqlState === '23000';
    }
}

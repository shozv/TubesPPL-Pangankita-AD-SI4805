<?php

namespace App\Services;

use App\Exceptions\ReviewDisputeException;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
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

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? $e->getCode();

        return (string) $sqlState === '23000';
    }
}

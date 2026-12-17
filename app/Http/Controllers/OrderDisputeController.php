<?php

namespace App\Http\Controllers;

use App\Exceptions\ReviewDisputeException;
use App\Http\Requests\StoreDisputeRequest;
use App\Models\Order;
use App\Services\DisputeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller sisi pembeli untuk mengajukan dispute/komplain pesanan selesai (PBI-12 / SKF-15).
 */
class OrderDisputeController extends Controller
{
    public function __construct(
        protected DisputeService $disputeService
    ) {}

    /**
     * Menyimpan pengajuan dispute pembeli untuk satu pesanan yang telah selesai.
     */
    public function store(StoreDisputeRequest $request, Order $order): JsonResponse|RedirectResponse
    {
        try {
            $dispute = $this->disputeService->submitDispute(
                $order,
                $request->user(),
                (string) $request->validated('reason'),
                $request->validated('description'),
                $request->file('evidence')
            );
        } catch (ReviewDisputeException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'error_code' => $e->errorCode(),
                ], $e->statusCode());
            }

            return redirect()->route('orders.show', $order)
                ->withInput()
                ->with('error', $e->getMessage())
                ->withErrors(['order' => $e->getMessage()]);
        }

        $successMessage = sprintf(
            'Pengajuan dispute untuk pesanan %s berhasil dikirim dan sedang menunggu peninjauan Admin.',
            $order->formattedOrderNumber()
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'dispute' => [
                    'id' => $dispute->id,
                    'order_id' => $dispute->order_id,
                    'user_id' => $dispute->user_id,
                    'merchant_id' => $dispute->merchant_id,
                    'reason' => $dispute->reason,
                    'description' => $dispute->description,
                    'evidence_path' => $dispute->evidence_path,
                    'status' => $dispute->status,
                    'created_at' => $dispute->created_at?->toIso8601String(),
                ],
            ], 201);
        }

        return redirect()->route('orders.show', $order)
            ->with('status', $successMessage);
    }

    /**
     * Menampilkan berkas bukti foto dispute secara aman dari disk privat
     * untuk pembeli pemilik pesanan, merchant terkait, atau Admin.
     */
    public function evidence(Request $request, Order $order): StreamedResponse
    {
        $user = $request->user();

        $isOwner = $order->isOwnedBy($user);
        $isMerchantOwner = $user->isMerchant() && $user->merchant?->id === $order->merchant_id;
        $isAdmin = $user->isAdmin();

        abort_unless(
            $isOwner || $isMerchantOwner || $isAdmin,
            403,
            'Anda tidak memiliki hak akses untuk melihat bukti foto dispute pesanan ini.'
        );

        $dispute = $order->dispute;

        abort_unless(
            $dispute !== null && $dispute->hasAvailableEvidence(),
            404,
            'Bukti foto dispute tidak ditemukan.'
        );

        return Storage::disk(DisputeService::EVIDENCE_DISK)->response((string) $dispute->evidence_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

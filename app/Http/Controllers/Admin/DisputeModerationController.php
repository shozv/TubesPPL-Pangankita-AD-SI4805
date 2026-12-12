<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ReviewDisputeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ModerateDisputeRequest;
use App\Models\Dispute;
use App\Services\DisputeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller sisi Admin untuk memeriksa bukti dan memutuskan dispute pembeli (PBI-12 / SKF-15 & UC-16).
 * Rute dipasangi middleware `auth` + `role:admin` di `routes/web.php`.
 */
class DisputeModerationController extends Controller
{
    public function __construct(
        protected DisputeService $disputeService
    ) {}

    /**
     * Menampilkan daftar antrean dan detail dispute yang dipilih berdasarkan status.
     */
    public function index(Request $request): View|JsonResponse
    {
        $status = (string) $request->query('status', Dispute::STATUS_OPEN);
        $allowedFilters = [...Dispute::STATUSES, 'all'];
        if (! in_array($status, $allowedFilters, true)) {
            $status = Dispute::STATUS_OPEN;
        }

        $keyword = trim((string) $request->query('q', ''));
        $orderIdSearch = null;
        if ($keyword !== '' && preg_match('/^(?:#?PK-\d{8}-)?0*(\d+)$/i', $keyword, $matches) === 1) {
            $orderIdSearch = (int) $matches[1];
        }

        $disputes = Dispute::query()
            ->with(['order.items.batch.product', 'order.review', 'user', 'merchant', 'resolver'])
            ->when($status !== 'all', fn ($query) => $query->status($status))
            ->when($keyword !== '', function ($query) use ($keyword, $orderIdSearch): void {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $keyword).'%';

                $query->where(function ($q) use ($like, $orderIdSearch): void {
                    $q->where('reason', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like))
                        ->orWhereHas('merchant', fn ($m) => $m->where('store_name', 'like', $like));

                    if ($orderIdSearch !== null && $orderIdSearch > 0) {
                        $q->orWhere('order_id', $orderIdSearch);
                    }
                });
            })
            ->latest()
            ->limit(50)
            ->get();

        $selected = $request->filled('dispute')
            ? Dispute::with(['order.items.batch.product', 'order.review', 'user', 'merchant', 'resolver'])
                ->find($request->integer('dispute'))
            : null;
        $selected ??= $disputes->first();

        $openCount = Dispute::status(Dispute::STATUS_OPEN)->count();
        $resolvedCount = Dispute::status(Dispute::STATUS_RESOLVED)->count();
        $rejectedCount = Dispute::status(Dispute::STATUS_REJECTED)->count();

        $counts = [
            Dispute::STATUS_OPEN => $openCount,
            Dispute::STATUS_RESOLVED => $resolvedCount,
            Dispute::STATUS_REJECTED => $rejectedCount,
            'all' => $openCount + $resolvedCount + $rejectedCount,
        ];

        if ($request->wantsJson()) {
            return response()->json([
                'status' => $status,
                'keyword' => $keyword,
                'counts' => $counts,
                'disputes' => $disputes,
                'selected' => $selected,
            ]);
        }

        return view('admin.disputes.index', [
            'disputes' => $disputes,
            'selected' => $selected,
            'status' => $status,
            'keyword' => $keyword,
            'counts' => $counts,
        ]);
    }

    /**
     * Memutuskan dispute (`resolved` atau `rejected`) beserta catatan keputusan Admin.
     */
    public function update(ModerateDisputeRequest $request, Dispute $dispute): JsonResponse|RedirectResponse
    {
        try {
            $updated = $this->disputeService->resolveDispute(
                $dispute,
                $request->user(),
                (string) $request->validated('status'),
                (string) $request->validated('admin_note')
            );
        } catch (ReviewDisputeException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'error_code' => $e->errorCode(),
                ], $e->statusCode());
            }

            return redirect()
                ->route('admin.disputes.index', ['status' => $dispute->status, 'dispute' => $dispute->id])
                ->with('error', $e->getMessage());
        }

        $decisionLabel = $updated->isResolved() ? 'disetujui (resolved)' : 'ditolak (rejected)';
        $orderNumber = $updated->order?->formattedOrderNumber() ?? ('#'.$updated->order_id);
        $successMessage = "Dispute untuk pesanan {$orderNumber} berhasil diputuskan sebagai {$decisionLabel}.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'dispute' => [
                    'id' => $updated->id,
                    'order_id' => $updated->order_id,
                    'order_status' => $updated->order?->status,
                    'status' => $updated->status,
                    'admin_note' => $updated->admin_note,
                    'resolved_at' => $updated->resolved_at?->toIso8601String(),
                    'resolved_by' => $updated->resolved_by,
                ],
            ]);
        }

        return redirect()
            ->route('admin.disputes.index', ['status' => $updated->status, 'dispute' => $updated->id])
            ->with('status', $successMessage);
    }

    /**
     * Menampilkan berkas bukti foto dispute dari disk privat khusus untuk Admin.
     */
    public function evidence(Dispute $dispute): StreamedResponse
    {
        $path = $dispute->evidence_path;

        abort_unless(
            $path && Storage::disk(DisputeService::EVIDENCE_DISK)->exists($path),
            404,
            'Bukti foto dispute tidak ditemukan.'
        );

        return Storage::disk(DisputeService::EVIDENCE_DISK)->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}

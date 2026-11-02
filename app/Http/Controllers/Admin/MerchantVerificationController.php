<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PBI-13 — Admin memeriksa legalitas dan lokasi toko, lalu menyetujui atau menolak.
 * Rute dipasangi middleware role:admin di routes/web.php.
 */
class MerchantVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', Merchant::STATUS_PENDING);
        if (! in_array($status, [Merchant::STATUS_PENDING, Merchant::STATUS_VERIFIED, Merchant::STATUS_REJECTED], true)) {
            $status = Merchant::STATUS_PENDING;
        }

        $keyword = trim((string) $request->query('q', ''));

        $merchants = Merchant::query()
            ->with('user')
            ->where('verification_status', $status)
            ->when($keyword !== '', function ($query) use ($keyword) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $keyword).'%';
                $query->where(fn ($q) => $q->where('store_name', 'like', $like)->orWhere('city', 'like', $like));
            })
            ->latest()
            ->limit(50)
            ->get();

        // Merchant yang tampil di panel kanan: pilihan lewat ?merchant=ID, default yang teratas.
        $selected = $request->filled('merchant')
            ? Merchant::with(['user', 'verifier'])->find($request->integer('merchant'))
            : null;
        $selected ??= $merchants->first()?->load(['user', 'verifier']);

        return view('admin.merchants.index', [
            'merchants' => $merchants,
            'selected' => $selected,
            'status' => $status,
            'keyword' => $keyword,
            'counts' => [
                Merchant::STATUS_PENDING => Merchant::where('verification_status', Merchant::STATUS_PENDING)->count(),
                Merchant::STATUS_VERIFIED => Merchant::where('verification_status', Merchant::STATUS_VERIFIED)->count(),
                Merchant::STATUS_REJECTED => Merchant::where('verification_status', Merchant::STATUS_REJECTED)->count(),
            ],
        ]);
    }

    public function approve(Request $request, Merchant $merchant): RedirectResponse
    {
        $decided = DB::transaction(function () use ($request, $merchant) {
            $fresh = Merchant::whereKey($merchant->id)->lockForUpdate()->first();

            if (! $fresh->isPending()) {
                return false;
            }

            $fresh->update([
                'verification_status' => Merchant::STATUS_VERIFIED,
                'rejection_reason' => null,
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
            ]);

            Notification::create([
                'user_id' => $fresh->user_id,
                'type' => 'merchant_verified',
                'title' => 'Toko kamu sudah diverifikasi',
                'body' => 'Toko "'.$fresh->store_name.'" disetujui Admin. Menu Inventaris sekarang terbuka.',
            ]);

            return true;
        });

        return $this->backToList($merchant, $decided, 'Merchant "'.$merchant->store_name.'" diverifikasi.');
    }

    public function reject(Request $request, Merchant $merchant): RedirectResponse
    {
        $data = $request->validate(
            ['rejection_reason' => ['required', 'string', 'min:10', 'max:500']],
            [],
            ['rejection_reason' => 'catatan penolakan'],
        );

        $decided = DB::transaction(function () use ($request, $merchant, $data) {
            $fresh = Merchant::whereKey($merchant->id)->lockForUpdate()->first();

            if (! $fresh->isPending()) {
                return false;
            }

            $fresh->update([
                'verification_status' => Merchant::STATUS_REJECTED,
                'rejection_reason' => $data['rejection_reason'],
                'verified_at' => null,
                'verified_by' => $request->user()->id,
            ]);

            Notification::create([
                'user_id' => $fresh->user_id,
                'type' => 'merchant_rejected',
                'title' => 'Pengajuan toko ditolak',
                'body' => 'Alasan: '.$data['rejection_reason'],
            ]);

            return true;
        });

        return $this->backToList($merchant, $decided, 'Pengajuan "'.$merchant->store_name.'" ditolak.');
    }

    /**
     * Dokumen legalitas bersifat sensitif: dibaca dari disk privat dan hanya untuk Admin.
     */
    public function document(Merchant $merchant, string $type): StreamedResponse
    {
        $path = $type === 'photo' ? $merchant->store_photo_path : $merchant->legal_doc_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Dokumen tidak ditemukan.');

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function backToList(Merchant $merchant, bool $decided, string $successMessage): RedirectResponse
    {
        if (! $decided) {
            return redirect()
                ->route('admin.merchants.index', ['status' => Merchant::STATUS_PENDING])
                ->with('error', 'Pengajuan "'.$merchant->store_name.'" sudah diputuskan sebelumnya. Muat ulang daftar.');
        }

        return redirect()
            ->route('admin.merchants.index', ['status' => Merchant::STATUS_PENDING])
            ->with('status', $successMessage);
    }
}

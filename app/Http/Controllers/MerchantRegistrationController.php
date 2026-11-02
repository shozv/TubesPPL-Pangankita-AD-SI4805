<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterMerchantRequest;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * PBI-13 — merchant baru mendaftar dan berstatus pending sampai Admin memutuskan.
 * Dokumen legalitas disimpan di disk privat (storage/app/private), bukan disk public,
 * dan hanya bisa dibuka Admin lewat Admin\MerchantVerificationController::document().
 */
class MerchantRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register-merchant', [
            'categories' => RegisterMerchantRequest::BUSINESS_CATEGORIES,
        ]);
    }

    public function store(RegisterMerchantRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $stored = [];

        try {
            DB::transaction(function () use ($request, $data, &$stored) {
                $legalPath = $request->file('legal_doc')->store('legal-docs', 'local');
                $stored[] = $legalPath;

                $photoPath = null;
                if ($request->hasFile('store_photo')) {
                    $photoPath = $request->file('store_photo')->store('store-photos', 'local');
                    $stored[] = $photoPath;
                }

                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => User::ROLE_MERCHANT,
                    'phone' => $data['phone'],
                ]);

                $user->merchant()->create([
                    'store_name' => $data['store_name'],
                    'business_category' => $data['business_category'],
                    'address' => $data['address'],
                    'city' => $data['city'],
                    'district' => $data['district'],
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'phone' => $data['phone'],
                    'operating_hours' => $data['operating_hours'] ?? null,
                    'legal_doc_path' => $legalPath,
                    'store_photo_path' => $photoPath,
                    'verification_status' => Merchant::STATUS_PENDING,
                ]);
            });
        } catch (\Throwable $e) {
            // Transaksi DB tidak menghapus berkas; bersihkan supaya tidak jadi yatim.
            Storage::disk('local')->delete($stored);

            throw $e;
        }

        return redirect()
            ->route('login')
            ->with('status', 'Pendaftaran terkirim. Akun bisa dipakai berjualan setelah dokumen diverifikasi Admin.');
    }
}

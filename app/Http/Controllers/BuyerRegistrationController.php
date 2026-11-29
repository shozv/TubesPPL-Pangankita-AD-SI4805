<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterBuyerRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Autentikasi multi-peran (UC-01) — pembeli mendaftar sendiri lalu langsung masuk.
 * Berbeda dengan merchant, pembeli tidak perlu verifikasi Admin.
 */
class BuyerRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register-buyer');
    }

    public function store(RegisterBuyerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'],
            'role' => User::ROLE_BUYER,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('catalog.clearance')
            ->with('status', 'Akun pembeli dibuat. Selamat berbelanja produk clearance.');
    }
}

@extends('layouts.app')

@section('title', 'Aturan Dynamic Pricing — PanganKita')
@section('page-title', 'Aturan Dynamic Pricing Bertingkat')
@section('page-subtitle', 'PBI-04 — Konfigurasi potongan harga otomatis toko Anda berdasarkan sisa hari kedaluwarsa')

@section('content')
<div class="space-y-6">

    @if (session('success'))
        <div class="flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="alert">
            <svg class="size-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <p>{{ session('success') }}</p>
        </div>
    @endif

    {{-- Form Tambah Aturan Baru --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Tambah Aturan Diskon Toko</h2>
                <p class="text-xs text-slate-500">Tentukan persentase potongan harga saat produk mendekati tanggal kedaluwarsa.</p>
            </div>
            <span class="status-chip bg-emerald-50 text-emerald-700 border border-emerald-200">
                Toko: {{ $merchant->store_name }}
            </span>
        </div>

        <form action="{{ route('merchant.discount-rules.store') }}" method="POST" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5 items-end">
            @csrf
            <div>
                <label for="min_days" class="block text-xs font-medium text-slate-700">Min Sisa Hari</label>
                <input type="number" id="min_days" name="min_days" min="0" value="{{ old('min_days', 0) }}" required
                    class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 @error('min_days') border-rose-500 @enderror"
                    placeholder="mis. 0">
                @error('min_days') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="max_days" class="block text-xs font-medium text-slate-700">Max Sisa Hari</label>
                <input type="number" id="max_days" name="max_days" min="0" value="{{ old('max_days', 1) }}" required
                    class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 @error('max_days') border-rose-500 @enderror"
                    placeholder="mis. 1">
                @error('max_days') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="discount_pct" class="block text-xs font-medium text-slate-700">Diskon (%)</label>
                <div class="relative mt-1">
                    <input type="number" id="discount_pct" name="discount_pct" step="0.1" min="1" max="100" value="{{ old('discount_pct', 70) }}" required
                        class="w-full rounded-md border border-slate-300 px-3 py-2 pr-7 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 @error('discount_pct') border-rose-500 @enderror">
                    <span class="absolute inset-y-0 right-3 flex items-center text-xs text-slate-400 font-semibold">%</span>
                </div>
                @error('discount_pct') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="min_price_floor" class="block text-xs font-medium text-slate-700">Harga Dasar Terendah (Floor)</label>
                <div class="relative mt-1">
                    <input type="number" id="min_price_floor" name="min_price_floor" min="0" value="{{ old('min_price_floor') }}" placeholder="Opsional (Rp)"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 @error('min_price_floor') border-rose-500 @enderror">
                </div>
                @error('min_price_floor') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <button type="submit" class="w-full rounded-md bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 transition-colors">
                    + Simpan Aturan
                </button>
            </div>
        </form>

        {{-- Preview Simulasi Harga Real-Time --}}
        <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2 text-xs text-slate-600">
                <label for="sim-normal-price" class="font-medium text-slate-700 shrink-0">Simulasi Harga Normal (Rp):</label>
                <input type="number" id="sim-normal-price" min="0" step="500" value="20000"
                    class="w-28 rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-slate-500">Estimasi Harga Clearance:</span>
                <span id="sim-final-price" class="text-sm font-extrabold text-emerald-700">Rp6.000</span>
                <span id="sim-floor-badge" class="hidden status-chip bg-amber-100 text-amber-800 text-[11px] font-semibold">Ditahan Floor</span>
            </div>
        </div>
    </section>

    {{-- Tabel Aturan Toko --}}
    <section class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="border-b border-slate-100 p-4 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Daftar Aturan Diskon Aktif</h3>
                <p class="text-xs text-slate-500">Jika sisa hari batch masuk beberapa aturan sekaligus, sistem otomatis memilih persentase diskon tertinggi.</p>
            </div>
            <span class="status-chip bg-slate-100 text-slate-700">{{ $rules->count() }} aturan kustom</span>
        </div>

        <div class="table-scroll">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 font-medium">Rentang Sisa Hari</th>
                        <th class="px-4 py-3 font-medium">Potongan Diskon</th>
                        <th class="px-4 py-3 font-medium">Harga Batas Bawah (Floor)</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rules as $rule)
                        @php
                            $hasOverlap = $rule->is_active && $rules->contains(function ($other) use ($rule) {
                                return $other->id !== $rule->id
                                    && $other->is_active
                                    && $rule->min_days <= $other->max_days
                                    && $rule->max_days >= $other->min_days;
                            });
                        @endphp
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                Sisa {{ $rule->min_days }} s/d {{ $rule->max_days }} Hari Menuju Kedaluwarsa
                                @if($hasOverlap)
                                    <span class="mt-1 inline-flex items-center rounded bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 border border-amber-200">
                                        Rentang tumpang tindih — sistem pilih diskon terbesar
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="status-chip bg-emerald-100 text-emerald-800 text-xs font-bold">
                                    Diskon {{ rtrim(rtrim(number_format((float) $rule->discount_pct, 1, '.', ''), '0'), '.') }}%
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                @if($rule->min_price_floor)
                                    <span class="font-medium text-slate-800">Rp{{ number_format($rule->min_price_floor, 0, ',', '.') }}</span>
                                    <span class="text-xs text-slate-400 block">(harga tidak akan jatuh di bawah ini)</span>
                                @else
                                    <span class="text-xs text-slate-400">Tidak dibatasi floor</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($rule->is_active)
                                    <span class="status-chip bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                @else
                                    <span class="status-chip bg-slate-100 text-slate-500">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                {{-- Tombol Modal Edit --}}
                                <button type="button" onclick="openEditModal({{ $rule->id }}, {{ $rule->min_days }}, {{ $rule->max_days }}, {{ $rule->discount_pct }}, '{{ $rule->min_price_floor }}', {{ $rule->is_active ? 'true' : 'false' }})"
                                    class="rounded px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition">
                                    Ubah
                                </button>

                                {{-- Tombol Hapus --}}
                                <form action="{{ route('merchant.discount-rules.destroy', $rule) }}" method="POST" class="inline" onsubmit="return confirm('Hapus aturan diskon ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:text-rose-700 transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                <p class="text-sm font-medium">Toko Anda belum memiliki aturan diskon khusus.</p>
                                <p class="text-xs text-slate-400 mt-1">Sistem saat ini otomatis memberlakukan <strong>Aturan Bawaan Sistem</strong> di bawah ini agar stok Anda tetap terbit ke katalog clearance.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Aturan Default Sistem (Info Mockup Banner) --}}
    <section class="rounded-xl border border-amber-200 bg-amber-50/70 p-5">
        <div class="flex items-start gap-3">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-800 font-bold text-sm">ℹ️</span>
            <div>
                <h3 class="text-sm font-semibold text-amber-900">Aturan Bawaan Sistem (Fallback PBI-04)</h3>
                <p class="text-xs text-amber-800 mt-0.5">
                    Bila toko belum mengonfigurasi aturan kustom, sistem secara otomatis menerapkan skema diskon berikut saat batch mendekati tanggal kedaluwarsa:
                </p>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    @foreach($defaultRules as $default)
                        <div class="rounded-lg border border-amber-200 bg-white p-3.5 text-xs shadow-xs flex flex-col justify-between gap-2">
                            <div>
                                <span class="status-chip bg-amber-100 text-amber-900 text-[10px] mb-1">Tier {{ $loop->iteration }}</span>
                                <p class="font-bold text-slate-800 text-sm">Sisa {{ $default['min_days'] }} – {{ $default['max_days'] }} Hari</p>
                                <p class="mt-1 text-emerald-700 font-extrabold text-base">Diskon {{ $default['discount_pct'] }}%</p>
                            </div>
                            <button type="button"
                                onclick="applyPresetRule({{ $default['min_days'] }}, {{ $default['max_days'] }}, {{ $default['discount_pct'] }})"
                                class="w-full rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors">
                                Gunakan ke Form
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

</div>

{{-- Modal Dialog Ubah Aturan --}}
<div id="edit-rule-modal" class="fixed inset-0 z-50 hidden bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-6 border border-slate-200">
        <h3 class="text-base font-bold text-slate-900 mb-1">Ubah Aturan Diskon</h3>
        <p class="text-xs text-slate-500 mb-4">Perbarui rentang hari, persentase diskon, atau batas harga dasar.</p>

        <form id="edit-rule-form" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700">Min Hari</label>
                    <input type="number" id="modal-min-days" name="min_days" min="0" required
                        class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700">Max Hari</label>
                    <input type="number" id="modal-max-days" name="max_days" min="0" required
                        class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Potongan Diskon (%)</label>
                <input type="number" id="modal-discount" name="discount_pct" step="0.1" min="1" max="100" required
                    class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Harga Dasar Terendah (Floor Rp)</label>
                <input type="number" id="modal-floor" name="min_price_floor" min="0" placeholder="Kosongkan jika tanpa batas"
                    class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" id="modal-is-active" name="is_active" value="1"
                    class="size-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-500">
                <label for="modal-is-active" class="text-xs font-medium text-slate-700">Aktifkan aturan diskon ini</label>
            </div>
            <div class="mt-5 flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeEditModal()" class="rounded-md border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </button>
                <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(id, minDays, maxDays, discount, floor, isActive = true) {
        const form = document.getElementById('edit-rule-form');
        form.action = `/merchant/aturan-diskon/${id}`;
        document.getElementById('modal-min-days').value = minDays;
        document.getElementById('modal-max-days').value = maxDays;
        document.getElementById('modal-discount').value = discount;
        document.getElementById('modal-floor').value = floor || '';
        document.getElementById('modal-is-active').checked = Boolean(isActive);
        document.getElementById('edit-rule-modal').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('edit-rule-modal').classList.add('hidden');
    }

    document.getElementById('edit-rule-modal')?.addEventListener('click', function (e) {
        if (e.target === this) {
            closeEditModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeEditModal();
        }
    });

    function updatePriceSimulation() {
        const normalInput = document.getElementById('sim-normal-price');
        const discountInput = document.getElementById('discount_pct');
        const floorInput = document.getElementById('min_price_floor');
        const outputEl = document.getElementById('sim-final-price');
        const badgeEl = document.getElementById('sim-floor-badge');

        if (!normalInput || !discountInput || !outputEl) return;

        const normalPrice = Math.max(0, parseFloat(normalInput.value) || 0);
        const pct = Math.min(100, Math.max(0, parseFloat(discountInput.value) || 0));
        const floorPrice = parseFloat(floorInput?.value);

        let finalPrice = normalPrice * (1 - pct / 100);
        let floorApplied = false;

        if (!isNaN(floorPrice) && floorPrice > 0 && finalPrice < floorPrice) {
            finalPrice = Math.min(normalPrice, floorPrice);
            floorApplied = true;
        }

        outputEl.textContent = 'Rp' + Math.round(finalPrice).toLocaleString('id-ID');
        badgeEl?.classList.toggle('hidden', !floorApplied);
    }

    ['sim-normal-price', 'discount_pct', 'min_price_floor'].forEach(function (id) {
        document.getElementById(id)?.addEventListener('input', updatePriceSimulation);
    });
    updatePriceSimulation();

    function applyPresetRule(minDays, maxDays, discountPct) {
        const minInput = document.getElementById('min_days');
        const maxInput = document.getElementById('max_days');
        const pctInput = document.getElementById('discount_pct');
        const floorInput = document.getElementById('min_price_floor');

        if (minInput) minInput.value = minDays;
        if (maxInput) maxInput.value = maxDays;
        if (pctInput) pctInput.value = discountPct;

        updatePriceSimulation();
        minInput?.closest('section')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        floorInput?.focus();
    }
</script>
@endsection

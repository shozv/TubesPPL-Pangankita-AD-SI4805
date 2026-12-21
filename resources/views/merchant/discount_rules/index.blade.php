@extends('layouts.app')

@section('title', 'Aturan Dynamic Pricing Bertingkat | PanganKita')
@section('page-title', 'Aturan diskon bertingkat')
@section('page-subtitle', 'Potongan harga otomatis berdasarkan sisa hari sebelum kedaluwarsa')

@push('header-actions')
    <span class="chip chip-brand">{{ $merchant->store_name }}</span>
@endpush

@section('content')
    @php
        $input = 'kolom angka mt-1 h-11 w-full px-3.5 text-sm';
        $label = 'block text-sm font-bold text-redup';
        $error = 'mt-1 text-xs text-rose-700';
        $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
        $pct = fn ($value) => rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
        $th = 'px-5 py-3 font-extrabold';
    @endphp

    <div class="space-y-6">
        @if (session('success'))
            <div class="flex items-start gap-3 rounded-lg border border-brand-800 bg-brand-50 px-4 py-3 text-sm text-tinta" role="status">
                <span class="font-extrabold text-brand-900">Berhasil.</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <section aria-labelledby="judul-tambah-aturan" class="rounded-xl border border-[#D5DFDF] bg-white p-5">
            <h2 id="judul-tambah-aturan" class="text-base font-extrabold text-tinta">Tambah aturan diskon toko</h2>
            <p class="mt-0.5 text-xs text-redup">Tentukan persentase potongan saat produk mendekati tanggal kedaluwarsa. Bila sisa hari batch memenuhi beberapa aturan sekaligus, sistem memilih potongan terbesar.</p>

            <form action="{{ route('merchant.discount-rules.store') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5 xl:items-end">
                @csrf
                <div>
                    <label for="min_days" class="{{ $label }}">Minimal sisa hari</label>
                    <input type="number" id="min_days" name="min_days" min="0" value="{{ old('min_days', 0) }}" required {!! $invalid('min_days') !!} class="{{ $input }}">
                    @error('min_days') <p id="min_days-error" class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="max_days" class="{{ $label }}">Maksimal sisa hari</label>
                    <input type="number" id="max_days" name="max_days" min="0" value="{{ old('max_days', 1) }}" required {!! $invalid('max_days') !!} class="{{ $input }}">
                    @error('max_days') <p id="max_days-error" class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="discount_pct" class="{{ $label }}">Potongan diskon (%)</label>
                    <input type="number" id="discount_pct" name="discount_pct" step="0.1" min="1" max="100" value="{{ old('discount_pct', 70) }}" required {!! $invalid('discount_pct') !!} class="{{ $input }}">
                    @error('discount_pct') <p id="discount_pct-error" class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="min_price_floor" class="{{ $label }}">Batas harga bawah (Rp)</label>
                    <input type="number" id="min_price_floor" name="min_price_floor" min="0" value="{{ old('min_price_floor') }}" placeholder="Opsional, contoh: 5000" {!! $invalid('min_price_floor') !!} class="{{ $input }}">
                    @error('min_price_floor') <p id="min_price_floor-error" class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <div>
                    <button type="submit" class="tombol-utama w-full px-5 text-sm">+ Simpan aturan</button>
                </div>
            </form>

            <div class="mt-4 flex flex-col gap-3 rounded-lg border border-[#D5DFDF] bg-[#F7FAFA] px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <label for="sim-normal-price" class="shrink-0 font-bold text-redup">Simulasi harga normal (Rp)</label>
                    <input type="number" id="sim-normal-price" min="0" step="500" value="20000" class="kolom angka h-11 w-32 px-3 text-sm font-bold">
                </div>
                <div class="flex flex-wrap items-center gap-2 text-sm" aria-live="polite">
                    <span class="text-redup">Estimasi harga clearance:</span>
                    <span id="sim-final-price" class="angka text-base font-black text-brand-800">Rp6.000</span>
                    <span id="sim-floor-badge" class="chip chip-peringatan hidden">Ditahan batas harga bawah</span>
                </div>
            </div>
        </section>

        <section aria-labelledby="judul-aturan-aktif" class="rounded-xl border border-[#D5DFDF] bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#D5DFDF] px-5 py-4">
                <div>
                    <h2 id="judul-aturan-aktif" class="text-base font-extrabold text-tinta">Daftar aturan kustom toko</h2>
                    <p class="text-xs text-redup">Aturan di bawah ini menggantikan skema diskon bawaan sistem.</p>
                </div>
                <span class="chip chip-netral angka">{{ $rules->count() }} aturan kustom</span>
            </div>

            <div class="table-scroll">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                        <tr>
                            <th scope="col" class="{{ $th }}">Rentang sisa hari</th>
                            <th scope="col" class="{{ $th }}">Potongan</th>
                            <th scope="col" class="{{ $th }}">Batas harga bawah</th>
                            <th scope="col" class="{{ $th }}">Status</th>
                            <th scope="col" class="{{ $th }} text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D5DFDF]">
                        @forelse ($rules as $rule)
                            @php
                                $hasOverlap = $rule->is_active && $rules->contains(function ($other) use ($rule) {
                                    return $other->id !== $rule->id
                                        && $other->is_active
                                        && $rule->min_days <= $other->max_days
                                        && $rule->max_days >= $other->min_days;
                                });
                                $range = 'sisa ' . $rule->min_days . ' sampai ' . $rule->max_days . ' hari';
                            @endphp
                            <tr>
                                <td class="px-5 py-3.5">
                                    <p class="angka font-extrabold text-tinta">Sisa {{ $rule->min_days }} sampai {{ $rule->max_days }} hari</p>
                                    @if ($hasOverlap)
                                        <span class="chip chip-peringatan mt-1">Rentang tumpang tindih: sistem memakai diskon terbesar</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5"><span class="chip chip-brand angka">Diskon {{ $pct($rule->discount_pct) }}%</span></td>
                                <td class="px-5 py-3.5">
                                    @if ($rule->min_price_floor)
                                        <span class="angka font-bold text-tinta">Rp{{ number_format($rule->min_price_floor, 0, ',', '.') }}</span>
                                        <span class="block text-xs text-redup">Harga tidak turun di bawah nilai ini</span>
                                    @else
                                        <span class="text-xs text-redup">Tanpa batas bawah</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="chip {{ $rule->is_active ? 'chip-brand' : 'chip-netral' }}">{{ $rule->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        <button type="button" data-dialog-open="#edit-rule-modal" data-edit-rule
                                                data-action="{{ route('merchant.discount-rules.update', $rule) }}"
                                                data-min="{{ $rule->min_days }}" data-max="{{ $rule->max_days }}"
                                                data-pct="{{ $pct($rule->discount_pct) }}" data-floor="{{ $rule->min_price_floor }}"
                                                data-active="{{ $rule->is_active ? '1' : '0' }}"
                                                aria-label="Ubah aturan {{ $range }}"
                                                class="tautan min-h-11 font-bold">Ubah</button>
                                        <form action="{{ route('merchant.discount-rules.destroy', $rule) }}" method="POST"
                                              data-confirm="Hapus aturan diskon {{ $range }}?"
                                              data-confirm-body="Harga batch terkait akan dihitung ulang berdasarkan aturan yang tersisa."
                                              data-confirm-label="Hapus aturan" data-confirm-tone="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Hapus aturan {{ $range }}" class="min-h-11 font-bold text-[#BE123C] underline hover:text-[#9F1239]">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center">
                                    <p class="text-base font-extrabold text-tinta">Belum ada aturan diskon kustom</p>
                                    <p class="mx-auto mt-1 max-w-md text-sm text-redup">Toko Anda memakai skema bawaan sistem di bawah ini. Gunakan form di atas bila ingin mengatur persentase sendiri.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-labelledby="judul-skema-bawaan" class="rounded-xl border border-[#D5DFDF] bg-white p-5">
            <h2 id="judul-skema-bawaan" class="text-base font-extrabold text-tinta">Skema diskon bawaan sistem</h2>
            <p class="mt-1 text-xs text-redup">Bila toko belum membuat aturan kustom, sistem memberlakukan tingkat potongan berikut saat batch mendekati tanggal kedaluwarsa:</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                @foreach ($defaultRules as $default)
                    <div class="flex flex-col justify-between gap-3 rounded-lg border border-[#D5DFDF] bg-[#F7FAFA] p-3.5">
                        <div>
                            <p class="angka text-sm font-bold text-tinta">Sisa {{ $default['min_days'] }} sampai {{ $default['max_days'] }} hari</p>
                            <p class="angka mt-0.5 text-base font-black text-brand-800">Diskon {{ $default['discount_pct'] }}%</p>
                        </div>
                        <button type="button"
                                data-preset-min="{{ $default['min_days'] }}" data-preset-max="{{ $default['max_days'] }}" data-preset-pct="{{ $default['discount_pct'] }}"
                                class="tombol-garis w-full px-3 text-xs">Gunakan ke form</button>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <dialog id="edit-rule-modal" class="app-dialog" aria-labelledby="judul-dialog-ubah">
        <div class="p-6">
            <h2 id="judul-dialog-ubah" class="text-lg font-extrabold text-tinta">Ubah aturan diskon</h2>
            <p class="mt-1 text-xs text-redup">Perbarui rentang sisa hari, persentase potongan, atau batas harga bawah.</p>

            <form id="edit-rule-form" method="POST" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="modal-min-days" class="{{ $label }}">Minimal hari</label>
                        <input type="number" id="modal-min-days" name="min_days" min="0" required class="{{ $input }}">
                    </div>
                    <div>
                        <label for="modal-max-days" class="{{ $label }}">Maksimal hari</label>
                        <input type="number" id="modal-max-days" name="max_days" min="0" required class="{{ $input }}">
                    </div>
                </div>
                <div>
                    <label for="modal-discount" class="{{ $label }}">Potongan diskon (%)</label>
                    <input type="number" id="modal-discount" name="discount_pct" step="0.1" min="1" max="100" required class="{{ $input }}">
                </div>
                <div>
                    <label for="modal-floor" class="{{ $label }}">Batas harga bawah (Rp, opsional)</label>
                    <input type="number" id="modal-floor" name="min_price_floor" min="0" placeholder="Kosongkan jika tanpa batas" class="{{ $input }}">
                </div>
                <div>
                    <input type="hidden" name="is_active" value="0">
                    <label for="modal-is-active" class="flex min-h-11 w-fit items-center gap-2.5 text-sm font-bold text-tinta">
                        <input type="checkbox" id="modal-is-active" name="is_active" value="1" class="size-[18px] accent-brand-800">
                        Aktifkan aturan diskon ini
                    </label>
                </div>
                <div class="flex flex-wrap justify-end gap-2.5 border-t border-[#D5DFDF] pt-4">
                    <button type="button" data-dialog-close class="tombol-netral px-5 text-sm">Batal</button>
                    <button type="submit" class="tombol-utama px-6 text-sm">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </dialog>

    <script>
        (() => {
            // Isi dialog ubah dari data tombol; dialog dibuka oleh data-dialog-open di pangankita.js.
            const editForm = document.getElementById('edit-rule-form');
            document.querySelectorAll('[data-edit-rule]').forEach((button) => {
                button.addEventListener('click', () => {
                    editForm.action = button.dataset.action;
                    document.getElementById('modal-min-days').value = button.dataset.min;
                    document.getElementById('modal-max-days').value = button.dataset.max;
                    document.getElementById('modal-discount').value = button.dataset.pct;
                    document.getElementById('modal-floor').value = button.dataset.floor || '';
                    document.getElementById('modal-is-active').checked = button.dataset.active === '1';
                });
            });

            const normalInput = document.getElementById('sim-normal-price');
            const discountInput = document.getElementById('discount_pct');
            const floorInput = document.getElementById('min_price_floor');
            const outputEl = document.getElementById('sim-final-price');
            const badgeEl = document.getElementById('sim-floor-badge');

            const updatePriceSimulation = () => {
                const normalPrice = Math.max(0, parseFloat(normalInput.value) || 0);
                const pct = Math.min(100, Math.max(0, parseFloat(discountInput.value) || 0));
                const floorPrice = parseFloat(floorInput.value);

                let finalPrice = normalPrice * (1 - pct / 100);
                let floorApplied = false;

                if (!isNaN(floorPrice) && floorPrice > 0 && finalPrice < floorPrice) {
                    finalPrice = Math.min(normalPrice, floorPrice);
                    floorApplied = true;
                }

                outputEl.textContent = 'Rp' + Math.round(finalPrice).toLocaleString('id-ID');
                badgeEl.classList.toggle('hidden', !floorApplied);
            };

            [normalInput, discountInput, floorInput].forEach((el) => el.addEventListener('input', updatePriceSimulation));
            updatePriceSimulation();

            document.querySelectorAll('[data-preset-min]').forEach((button) => {
                button.addEventListener('click', () => {
                    document.getElementById('min_days').value = button.dataset.presetMin;
                    document.getElementById('max_days').value = button.dataset.presetMax;
                    discountInput.value = button.dataset.presetPct;
                    updatePriceSimulation();
                    document.getElementById('judul-tambah-aturan').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    floorInput.focus({ preventScroll: true });
                });
            });
        })();
    </script>
@endsection

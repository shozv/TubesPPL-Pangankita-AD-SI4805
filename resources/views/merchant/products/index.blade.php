@extends('layouts.app')

@section('title', 'Produk | PanganKita')
@section('page-title', 'Produk')
@section('page-subtitle', $merchant->store_name . ' · ' . $products->count() . ' produk terdaftar')

@push('header-actions')
    <a href="#form-tambah" class="rounded-md bg-emerald-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-emerald-800">Produk baru</a>
@endpush

@section('content')
    @php
        $input = fn (string $field) => 'mt-1 w-full rounded-md border bg-white px-3 py-2 text-sm focus:border-emerald-700 '
            . ($errors->has($field) ? 'border-rose-500' : 'border-slate-300');
        $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
    @endphp

    <div class="layout-form-aside grid gap-6">
        <section class="min-w-0 rounded-xl border border-slate-200 bg-white" aria-labelledby="judul-daftar-produk">
            <div class="border-b border-slate-200 px-5 py-3">
                <h2 id="judul-daftar-produk" class="text-sm font-semibold text-slate-900">Daftar produk</h2>
                <p class="text-xs text-slate-600">Batch selalu menempel ke produk, jadi produk dibuat dulu sebelum stok dicatat.</p>
            </div>
            <div class="table-scroll">
                <table class="w-full min-w-mini text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-2 font-medium">Nama</th>
                            <th scope="col" class="px-5 py-2 font-medium">Kategori</th>
                            <th scope="col" class="px-5 py-2 font-medium">Satuan</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Berat/unit</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Batch</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $product->name }}</p>
                                    @if ($product->description)
                                        <p class="text-xs text-slate-600">{{ $product->description }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-700">{{ $product->category?->name ?? 'Tanpa kategori' }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ $product->unit }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-slate-700">{{ rtrim(rtrim($product->weight_kg_per_unit, '0'), '.') }} kg</td>
                                <td class="px-5 py-3 text-right">
                                    <span class="status-chip bg-slate-100 text-slate-700">{{ $product->batches_count }} batch</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-600">
                                    <p class="font-medium text-slate-800">Belum ada produk.</p>
                                    <p class="mt-1">Tambahkan lewat form produk baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($products->isNotEmpty())
                <div class="border-t border-slate-200 px-5 py-3 text-sm">
                    <a href="{{ route('merchant.inventory.create') }}" class="font-medium text-emerald-700 hover:underline">Catat batch baru ›</a>
                </div>
            @endif
        </section>

        <section id="form-tambah" class="h-fit scroll-mt-6 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="judul-produk-baru">
            <h2 id="judul-produk-baru" class="text-sm font-semibold text-slate-900">Produk baru</h2>

            @if ($errors->any())
                <div class="mt-3 border-l-4 border-rose-600 bg-white px-3 py-2 text-sm text-rose-800" role="alert">Produk belum tersimpan. Periksa isian bertanda merah.</div>
            @endif

            <form method="POST" action="{{ route('merchant.products.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="text-sm font-medium text-slate-700" for="name">Nama produk</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="mis. Roti tawar gandum" {!! $invalid('name') !!} class="{{ $input('name') }}">
                    @error('name') <p id="name-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700" for="category_id">Kategori</label>
                    @php
                        $unitsByCategory = [
                            'Bahan Kering' => ['kg', 'gram', 'pack', 'bungkus'],
                            'Bakery' => ['pcs', 'pack', 'bungkus'],
                            'Dairy' => ['pcs', 'botol', 'pack', 'liter'],
                            'Minuman' => ['botol', 'kaleng', 'liter', 'pack'],
                            'Sayur & Segar' => ['ikat', 'kg', 'gram', 'pack'],
                        ];
                    @endphp
                    <select id="category_id" name="category_id" required {!! $invalid('category_id') !!} class="{{ $input('category_id') }}">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" data-units="{{ implode(',', $unitsByCategory[$category->name] ?? []) }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p id="category_id-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="unit">Satuan</label>
                        <select id="unit" name="unit" required {!! $invalid('unit') !!} class="{{ $input('unit') }}">
                            @foreach (['pcs', 'pack', 'kg', 'gram', 'liter', 'botol', 'kaleng', 'bungkus', 'ikat'] as $unit)
                                <option value="{{ $unit }}" @selected(old('unit', 'pcs') === $unit)>{{ $unit }}</option>
                            @endforeach
                        </select>
                        @error('unit') <p id="unit-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="weight_kg_per_unit">Berat per unit (kg)</label>
                        <input type="number" id="weight_kg_per_unit" name="weight_kg_per_unit" step="0.001" min="0.001" inputmode="decimal" value="{{ old('weight_kg_per_unit', '1') }}" required {!! $invalid('weight_kg_per_unit') !!} class="{{ $input('weight_kg_per_unit') }}">
                        @error('weight_kg_per_unit') <p id="weight_kg_per_unit-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700" for="description">Deskripsi <span class="font-normal text-slate-600">(opsional)</span></label>
                    <input type="text" id="description" name="description" value="{{ old('description') }}" maxlength="500" {!! $invalid('description') !!} class="{{ $input('description') }}">
                    @error('description') <p id="description-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
                <p class="text-xs text-slate-600">Berat per unit dipakai untuk menghitung pangan yang terselamatkan.</p>
                <button type="submit" class="w-full rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Simpan produk</button>
            </form>
            <script>
                // Satuan mengikuti kategori; kategori tanpa daftar (atau belum dipilih) menampilkan semua satuan.
                (() => {
                    const category = document.getElementById('category_id');
                    const unit = document.getElementById('unit');
                    const sync = () => {
                        const allowed = (category.selectedOptions[0]?.dataset.units || '').split(',').filter(Boolean);
                        for (const option of unit.options) {
                            option.hidden = option.disabled = allowed.length > 0 && !allowed.includes(option.value);
                        }
                        if (allowed.length && !allowed.includes(unit.value)) unit.value = allowed[0];
                    };
                    category.addEventListener('change', sync);
                    sync();
                })();
            </script>
        </section>
    </div>
@endsection

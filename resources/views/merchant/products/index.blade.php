@extends('layouts.app')

@section('title', 'Produk | PanganKita')
@section('page-title', 'Produk')
@section('page-subtitle', $merchant->store_name . ' · ' . $products->count() . ' produk terdaftar')

@push('header-actions')
    <a href="#form-tambah" class="tombol-utama px-5 text-sm">+ Produk baru</a>
@endpush

@section('content')
    @php
        $input = 'kolom mt-1 h-11 w-full px-3.5 text-sm';
        $label = 'block text-sm font-bold text-redup';
        $error = 'mt-1 text-xs text-rose-700';
        $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
        $th = 'px-5 py-3 font-extrabold';
    @endphp

    <div class="grid-form-samping grid gap-6">
        <section aria-labelledby="judul-daftar-produk" class="h-fit min-w-0 rounded-xl border border-[#D5DFDF] bg-white">
            <div class="border-b border-[#D5DFDF] px-5 py-4">
                <h2 id="judul-daftar-produk" class="text-base font-extrabold text-tinta">Daftar produk toko</h2>
                <p class="text-xs text-redup">Setiap batch stok merujuk pada produk di daftar ini, jadi produk dibuat dulu sebelum stok dicatat.</p>
            </div>
            <div class="table-scroll">
                <table class="w-full min-w-[540px] text-left text-sm">
                    <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                        <tr>
                            <th scope="col" class="{{ $th }}">Nama produk</th>
                            <th scope="col" class="{{ $th }}">Kategori</th>
                            <th scope="col" class="{{ $th }}">Satuan</th>
                            <th scope="col" class="{{ $th }} text-right">Berat / unit</th>
                            <th scope="col" class="{{ $th }} text-right">Batch</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D5DFDF]">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <p class="font-extrabold text-tinta">{{ $product->name }}</p>
                                    @if ($product->description)
                                        <p class="text-xs text-redup">{{ $product->description }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-tinta">{{ $product->category?->name ?? 'Tanpa kategori' }}</td>
                                <td class="px-5 py-3.5 text-tinta">{{ $product->unit }}</td>
                                <td class="angka whitespace-nowrap px-5 py-3.5 text-right text-tinta">{{ str_replace('.', ',', rtrim(rtrim($product->weight_kg_per_unit, '0'), '.')) }} kg</td>
                                <td class="px-5 py-3.5 text-right">
                                    <span class="chip {{ $product->batches_count > 0 ? 'chip-brand' : 'chip-netral' }} angka">{{ $product->batches_count }} batch</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <p class="text-lg font-extrabold text-tinta">Belum ada produk terdaftar di toko ini</p>
                                    <p class="mx-auto mt-1 max-w-md text-sm text-redup">Tambahkan minimal satu produk lewat form di samping sebelum mencatat batch stok di menu Inventaris FEFO.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($products->isNotEmpty())
                <footer class="border-t border-[#D5DFDF] px-5 py-3.5 text-sm">
                    <a href="{{ route('merchant.inventory.create') }}" class="tautan inline-flex min-h-11 items-center font-bold">Catat batch stok baru dari produk di atas</a>
                </footer>
            @endif
        </section>

        <section id="form-tambah" aria-labelledby="judul-produk-baru" class="h-fit scroll-mt-6 rounded-xl border border-[#D5DFDF] bg-white p-5">
            <h2 id="judul-produk-baru" class="text-base font-extrabold text-tinta">Tambah produk baru</h2>
            <p class="mt-1 text-xs text-redup">Pilihan satuan menyesuaikan kategori produk yang Anda pilih.</p>

            @if ($errors->any())
                <div class="mt-3 rounded-lg border border-rose-500 bg-rose-100 px-3 py-2 text-sm font-bold text-rose-800" role="alert">Produk belum tersimpan. Periksa isian bertanda merah.</div>
            @endif

            <form method="POST" action="{{ route('merchant.products.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="{{ $label }}" for="name">Nama produk</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="Contoh: Roti tawar gandum" {!! $invalid('name') !!} class="{{ $input }}">
                    @error('name') <p id="name-error" class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="{{ $label }}" for="category_id">Kategori</label>
                    @php
                        $unitsByCategory = [
                            'Bahan Kering' => ['kg', 'gram', 'pack', 'bungkus'],
                            'Bakery' => ['pcs', 'pack', 'bungkus'],
                            'Dairy' => ['pcs', 'botol', 'pack', 'liter'],
                            'Minuman' => ['botol', 'kaleng', 'liter', 'pack'],
                            'Sayur & Segar' => ['ikat', 'kg', 'gram', 'pack'],
                        ];
                    @endphp
                    <select id="category_id" name="category_id" required {!! $invalid('category_id') !!} class="{{ $input }} font-semibold">
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" data-units="{{ implode(',', $unitsByCategory[$category->name] ?? []) }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p id="category_id-error" class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $label }}" for="unit">Satuan jual</label>
                        <select id="unit" name="unit" required {!! $invalid('unit') !!} class="{{ $input }} font-semibold">
                            @foreach (['pcs', 'pack', 'kg', 'gram', 'liter', 'botol', 'kaleng', 'bungkus', 'ikat'] as $unit)
                                <option value="{{ $unit }}" @selected(old('unit', 'pcs') === $unit)>{{ $unit }}</option>
                            @endforeach
                        </select>
                        @error('unit') <p id="unit-error" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="weight_kg_per_unit">Berat per unit (kg)</label>
                        <input type="number" id="weight_kg_per_unit" name="weight_kg_per_unit" step="0.001" min="0.001" inputmode="decimal" value="{{ old('weight_kg_per_unit', '1') }}" required {!! $invalid('weight_kg_per_unit') !!} class="{{ $input }} angka">
                        @error('weight_kg_per_unit') <p id="weight_kg_per_unit-error" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="{{ $label }}" for="description">Deskripsi singkat (opsional)</label>
                    <input type="text" id="description" name="description" value="{{ old('description') }}" maxlength="500" placeholder="Keterangan isi atau kemasan" {!! $invalid('description') !!} class="{{ $input }}">
                    @error('description') <p id="description-error" class="{{ $error }}">{{ $message }}</p> @enderror
                </div>
                <p class="text-xs text-redup">Berat per unit dipakai sistem untuk menghitung akumulasi kilogram pangan terselamatkan.</p>
                <button type="submit" class="tombol-utama w-full text-sm">Simpan produk</button>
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

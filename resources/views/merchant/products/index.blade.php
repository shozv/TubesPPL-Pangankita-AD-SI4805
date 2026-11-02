@extends('layouts.app')

@section('title', 'Produk — PanganKita')
@section('page-title', 'Produk')
@section('page-subtitle', 'Toko ' . $merchant->store_name . ' · ' . $products->count() . ' produk terdaftar')

@push('header-actions')
    <button type="button" onclick="document.getElementById('form-tambah').scrollIntoView({ behavior: 'smooth' })"
            class="rounded-md bg-emerald-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors">+ Produk Baru</button>
@endpush

@section('content')
    {{-- Product list --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Daftar produk</h2>
                <p class="text-xs text-slate-500">Batch selalu menempel ke produk — produk harus dibuat dulu sebelum stok bisa dicatat.</p>
            </div>
        </div>
        <div class="table-scroll">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-2 font-medium">Nama</th>
                        <th class="px-5 py-2 font-medium">Kategori</th>
                        <th class="px-5 py-2 font-medium">Satuan</th>
                        <th class="px-5 py-2 font-medium">Berat/unit</th>
                        <th class="px-5 py-2 font-medium">Batch</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900">{{ $product->name }}</p>
                                @if($product->description)
                                    <p class="text-xs text-slate-500">{{ $product->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-700">{{ $product->category?->name ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $product->unit }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ rtrim(rtrim($product->weight_kg_per_unit, '0'), '.') }} kg</td>
                            <td class="px-5 py-3">
                                <span class="status-chip bg-slate-100 text-slate-600">{{ $product->batches_count }} batch</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada produk. Tambahkan lewat form di bawah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Add product form --}}
    <section id="form-tambah" class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-sm font-semibold text-slate-900">Tambah produk baru</h2>

        @if ($errors->any())
            <div class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('merchant.products.store') }}" class="mt-4">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-slate-700" for="name">Nama produk</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700" for="category_id">Kategori</label>
                    <select id="category_id" name="category_id" required
                            class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                        <option value="">— pilih kategori —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700" for="unit">Satuan</label>
                    <input type="text" id="unit" name="unit" value="{{ old('unit', 'pcs') }}" placeholder="pcs / pack / kg" required
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="text-sm font-medium text-slate-700" for="weight_kg_per_unit">Berat per unit (kg)</label>
                    <input type="number" id="weight_kg_per_unit" name="weight_kg_per_unit" step="0.001" min="0.001"
                           value="{{ old('weight_kg_per_unit', '1') }}" required
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                </div>
                <div class="sm:col-span-2">
                    <label class="text-sm font-medium text-slate-700" for="description">Deskripsi (opsional)</label>
                    <input type="text" id="description" name="description" value="{{ old('description') }}"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors">Simpan produk</button>
            </div>
        </form>
    </section>
@endsection

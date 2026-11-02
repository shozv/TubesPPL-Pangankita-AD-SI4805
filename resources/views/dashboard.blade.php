@extends('layouts.app')

@section('title', 'Dashboard — PanganKita')

@section('content')
    <div class="card">
        <h2 style="margin-top:0">Dashboard</h2>
        <p class="muted">
            Masuk sebagai <strong>{{ $user->name }}</strong> &middot; peran <strong>{{ $user->role }}</strong>
        </p>

        @if ($merchant)
            <p class="muted">
                Toko: <strong>{{ $merchant->store_name }}</strong> &middot;
                status verifikasi: <strong>{{ $merchant->verification_status }}</strong>
            </p>
        @endif

        <form method="POST" action="/logout" style="margin-top:16px">
            @csrf
            <button type="submit">Keluar</button>
        </form>
    </div>

    @if ($merchant)
        <div class="card" style="margin-top:20px">
            <h3 style="margin-top:0">Batch aktif (urutan FEFO)</h3>
            <table>
                <thead>
                    <tr><th>Produk</th><th>Lot</th><th>Qty</th><th>Kedaluwarsa</th><th>Sisa</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($merchant->products as $product)
                        @foreach ($product->batches->sortBy('expiry_date') as $batch)
                            <tr>
                                <td>{{ $product->name }}</td>
                                <td>{{ $batch->lot_number }}</td>
                                <td>{{ rtrim(rtrim($batch->qty_available, '0'), '.') }} {{ $product->unit }}</td>
                                <td>{{ $batch->expiry_date->format('d M Y') }}</td>
                                <td>H-{{ $batch->daysLeft() }}</td>
                                <td>
                                    <span class="badge badge-{{ in_array($batch->status, ['warning', 'normal'], true) ? $batch->status : 'critical' }}">
                                        {{ $batch->status }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="6" class="muted">Belum ada batch.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection

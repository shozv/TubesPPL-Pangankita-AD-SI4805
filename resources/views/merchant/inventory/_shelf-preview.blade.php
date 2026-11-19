{{-- Pratinjau tingkat masa simpan dari tanggal kedaluwarsa. Ambang sama dengan Batch::statusFromDaysLeft(). --}}
<div class="rounded-xl border border-slate-200 bg-white p-5" data-shelf-preview="#expiry_date" data-today="{{ now('Asia/Jakarta')->toDateString() }}">
    <h2 class="text-sm font-semibold text-slate-900">Pratinjau status</h2>
    <dl class="mt-3 space-y-2 text-sm">
        <div class="flex justify-between gap-3"><dt class="text-slate-600">Sisa hari</dt><dd class="font-medium tabular-nums text-slate-900" data-preview-days>Pilih tanggal</dd></div>
        <div class="flex justify-between gap-3"><dt class="text-slate-600">Tingkat masa simpan</dt><dd data-preview-level><span class="text-slate-600">–</span></dd></div>
    </dl>
    <p class="mt-3 text-xs text-slate-600" data-preview-note>Status final dihitung server saat disimpan.</p>
</div>

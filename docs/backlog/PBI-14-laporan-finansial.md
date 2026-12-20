# PBI-14 — Dashboard Laporan Finansial dan Cost Recovery

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 (23 November–20 Desember 2026) |
| Pemilik | Farha Qotrinnada (102022400360) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-12 |
| Entitas terkait | `orders`, `order_items`, `batches` |
| Bergantung pada | PBI-09, PBI-12 |
| Membuka jalan untuk | PBI-15 |

## Tujuan

Penjual melihat laporan nilai kerugian yang berhasil diselamatkan (*recovered revenue*), perputaran stok, dan riwayat penjualan harian/bulanan.

## Ruang Lingkup

- Rekapitulasi recovered revenue dari snapshot harga pokok pada pesanan `completed`.
- Ringkasan perputaran stok dan riwayat penjualan harian/bulanan.
- Penyaringan periode laporan.

## Kriteria Penerimaan

- [x] Halaman laporan menampilkan total recovered revenue dalam format rupiah.
- [x] Perhitungan memakai snapshot `unit_cost` dan kuantitas, bukan harga batch terkini.
- [x] Laporan menyajikan riwayat penjualan harian dan bulanan.
- [x] Penjual hanya melihat data tokonya sendiri.
- [x] Angka laporan ikut berubah setelah ada pesanan baru berstatus `completed`.

## Di Luar Cakupan

- Ekspor berkas (PDF/Excel) — dievaluasi setelah laporan inti selesai.

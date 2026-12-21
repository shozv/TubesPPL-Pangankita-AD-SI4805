# PBI-07 — Pencarian, Filter Diskon, dan Sortir Toko Terdekat

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 1 (1–22 November 2026) |
| Pemilik | Aqil Demisiva Aghdaq (102022430012) |
| Prioritas | Sedang |
| Kebutuhan fungsional | SKF-07 |
| Entitas terkait | `products`, `batches`, `categories`, `merchants` |
| Bergantung pada | PBI-05 |
| Membuka jalan untuk | PBI-08 |

## Tujuan

Pembeli dapat mencari bahan pangan, menyaring kategori dan rentang diskon, serta mengurutkan hasil berdasarkan jarak toko terdekat (*proximity filter*).

## Ruang Lingkup

- Pencarian berdasarkan nama produk atau nama toko.
- Filter kategori dan rentang diskon.
- Sortir jarak terdekat memakai `merchants.latitude`/`longitude` yang diisi penjual saat pendaftaran.

## Kriteria Penerimaan

- [x] Pencarian nama produk menyaring hasil setelah kata kunci dikirim (Enter atau tombol **Cari**).
  Diubah 20 Desember 2026 (keputusan PM): disesuaikan dengan bunyi SKF-07 di proposal, yang tidak mensyaratkan penyaringan saat diketik.
- [x] Filter kategori dan rentang diskon dapat digabung dengan pencarian.
- [x] Sortir jarak terdekat menampilkan estimasi jarak (mis. "1,2 km") pada tiap kartu produk.
- [x] Bila tidak ada hasil, muncul pesan kosong beserta tombol mengosongkan pencarian dan filter.
- [x] Hanya batch terbit yang muncul di katalog; batch `expired` tidak pernah tampil.

## Di Luar Cakupan

- Peta interaktif dan navigasi rute ke toko.
- Geocoding otomatis alamat menjadi koordinat (opsional, hanya dipakai bila diaktifkan).

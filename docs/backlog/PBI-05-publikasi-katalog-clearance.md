# PBI-05 — Publikasi Otomatis ke Katalog Pangan Clearance

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 — Pekan 7–9 |
| Pemilik | Andhika Zacky Pradhana Hudaya (102022400060) |
| Prioritas | Sedang |
| Kebutuhan fungsional | SKF-05 |
| Entitas terkait | `batches`, `discount_rules` |
| Bergantung pada | PBI-04 |
| Membuka jalan untuk | PBI-06, PBI-07 |

## Tujuan

Batch yang memasuki ambang kritis otomatis muncul di katalog publik "Pangan Clearance" dengan label harga diskon, sehingga membuka kanal penjualan baru tanpa input manual.

## Ruang Lingkup

- `DiscountEngine` dijalankan Scheduler setiap 00:01 WIB.
- `clearance_price = normal_price × (1 − discount_pct)`.
- Penerbitan batch ke katalog publik beserta label diskon.
- Katalog menampilkan *disclaimer banner* kewajiban konsumsi (SKNF-07).

## Kriteria Penerimaan

- [ ] Harga clearance setiap batch diperbarui otomatis setiap pergantian hari.
- [ ] Batch yang masuk ambang diskon tampil di katalog publik tanpa langkah manual.
- [ ] Label harga dan persentase diskon pada katalog sesuai hasil kalkulasi aturan penjual.
- [ ] Katalog menampilkan banner bahwa produk harus dikonsumsi sebelum tanggal tertera.
- [ ] Pemuatan katalog memakai cache Redis dengan waktu respons ≤ 2 detik (SKNF-01).

## Di Luar Cakupan

- Auto-delisting produk kedaluwarsa (PBI-06).
- Pencarian dan penyaringan katalog (PBI-07).

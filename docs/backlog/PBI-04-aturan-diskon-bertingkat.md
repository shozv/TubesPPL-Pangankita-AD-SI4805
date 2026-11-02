# PBI-04 — Konfigurasi Aturan Dynamic Pricing Bertingkat

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 — Pekan 7–9 |
| Pemilik | Andhika Zacky Pradhana Hudaya (102022400060) |
| Prioritas | Sedang |
| Kebutuhan fungsional | SKF-04 |
| Entitas terkait | `discount_rules` |
| Bergantung pada | PBI-01 |
| Membuka jalan untuk | PBI-05 |

## Tujuan

Penjual mengonfigurasi aturan persentase potongan harga dinamis berdasarkan rentang sisa masa simpan, tanpa menghitung atau mengubah label harga satu per satu.

## Ruang Lingkup

- CRUD aturan diskon per merchant: `min_days`, `max_days`, `discount_pct`, `min_price_floor`.
- Aturan default sistem dipakai bila penjual belum mengonfigurasi.

## Kriteria Penerimaan

- [ ] Penjual dapat menambah, mengubah, dan menghapus aturan diskon milik tokonya sendiri.
- [ ] Validasi menolak `min_days` > `max_days` dan `discount_pct` di luar rentang 0–100.
- [ ] Aturan tersimpan lengkap dengan batas harga terendah (`min_price_floor`).
- [ ] Saat penjual belum punya aturan, sistem memakai aturan default sehingga kalkulasi harian tetap berjalan.
- [ ] Penjual lain tidak dapat melihat atau mengubah aturan merchant tersebut.

## Di Luar Cakupan

- Perhitungan harga clearance harian (PBI-05).

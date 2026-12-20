# PBI-15 — Analitik Metrik Penyelamatan Pangan

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 (23 November–20 Desember 2026) |
| Pemilik | Farha Qotrinnada (102022400360) |
| Prioritas | Sedang |
| Kebutuhan fungsional | SKF-13 |
| Entitas terkait | `products`, `order_items` |
| Bergantung pada | PBI-14 |
| Membuka jalan untuk | — |

## Tujuan

Sistem menghitung dan menampilkan estimasi berat pangan yang berhasil diselamatkan (kg) serta estimasi reduksi emisi metana/jejak karbon secara akumulatif.

## Ruang Lingkup

- Perhitungan berat terselamatkan: `Σ(qty × products.weight_kg_per_unit)` untuk pesanan `completed`.
- Estimasi reduksi emisi metana/jejak karbon secara akumulatif.
- Tampilan metrik untuk penjual dan metrik global untuk Admin.

## Kriteria Penerimaan

- [x] Metrik menampilkan total berat pangan terselamatkan dalam kilogram.
- [x] Angka dihitung hanya dari pesanan berstatus `completed`.
- [x] Metrik menampilkan estimasi reduksi emisi/jejak karbon beserta satuan yang jelas.
- [x] Penjual melihat metrik tokonya; Admin melihat metrik lingkungan global.
- [x] Nilai metrik bertambah setelah ada pesanan baru yang selesai.

## Di Luar Cakupan

- Perhitungan emisi berbasis metodologi LCA penuh.

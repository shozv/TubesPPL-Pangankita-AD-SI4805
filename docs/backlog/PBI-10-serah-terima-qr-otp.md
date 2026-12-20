# PBI-10 — Validasi Serah Terima via QR Code/OTP

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 (23 November–20 Desember 2026) |
| Pemilik | Arvi Ahmad Nahid (102022400222) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-10 |
| Entitas terkait | `orders` |
| Bergantung pada | PBI-09 |
| Membuka jalan untuk | PBI-12 |

## Tujuan

Pesanan yang sudah dibayar diselesaikan lewat kode verifikasi unik (QR Code atau OTP) yang ditunjukkan pembeli dan dipindai penjual saat pengambilan barang.

## Ruang Lingkup

- Penerbitan `pickup_code` dengan `code_type` `qr` atau `otp` setelah order `paid`.
- Pemindaian/input kode pada sisi penjual.
- Validasi kode, kepemilikan toko, dan masa berlaku; order menjadi `completed`.

## Kriteria Penerimaan

- [ ] Kode serah terima muncul di halaman pesanan pembeli setelah pembayaran terverifikasi.
- [ ] Penjual dapat memindai QR atau memasukkan OTP dari halaman serah terima.
- [ ] Kode yang tidak valid, sudah dipakai, atau bukan milik toko tersebut ditolak.
- [ ] Kode kedaluwarsa tidak dapat dipakai lagi.
- [ ] Order berubah menjadi `completed` dan waktu serah terima tercatat; data masuk ke laporan dan metrik dampak.

## Di Luar Cakupan

- Ulasan dan dispute (PBI-12).

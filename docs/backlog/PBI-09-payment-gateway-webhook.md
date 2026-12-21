# PBI-09 — Integrasi Payment Gateway dan Verifikasi Webhook

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 (23 November–20 Desember 2026) |
| Pemilik | Aqil Demisiva Aghdaq (102022430012) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-09 |
| Entitas terkait | `payments`, `orders` |
| Bergantung pada | PBI-08 |
| Membuka jalan untuk | PBI-10, PBI-14 |

## Tujuan

Pembayaran digital (QRIS/E-Wallet) diverifikasi melalui payment gateway dan status pesanan diperbarui hanya dari notifikasi server-ke-server.

## Ruang Lingkup

- Pembuatan transaksi Midtrans/Xendit saat checkout.
- Pencatatan `gateway_ref`, `method`, `status`, `paid_at` pada `payments`.
- Penerimaan webhook dengan verifikasi tanda tangan, lalu order menjadi `paid`.

## Kriteria Penerimaan

- [x] Pembeli menerima instruksi pembayaran QRIS/E-Wallet dari gateway.
- [x] Rekam pembayaran menyimpan referensi transaksi gateway.
- [x] Perubahan status order menjadi `paid` hanya terjadi setelah webhook terverifikasi.
- [x] Webhook dengan tanda tangan tidak valid atau status tidak dikenali diabaikan dan dicatat pada log.
- [x] Webhook yang dikirim ulang (duplikat) tidak menggandakan pencatatan pembayaran.

## Di Luar Cakupan

- Refund otomatis melalui gateway (dispute ditangani manual oleh Admin pada PBI-12).

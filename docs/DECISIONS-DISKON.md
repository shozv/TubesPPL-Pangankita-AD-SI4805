# Keputusan Aturan Diskon (dasar PBI-04)

Ditetapkan: 3 November 2026 · Pemilik keputusan: PM (Ahmad) · Pelaksana: Andhika (PBI-04)
Status: final, dipakai sebagai acuan implementasi. Kalau ada yang ingin diubah, ubah dokumen ini
dulu, baru kodenya — bukan sebaliknya.

## Ringkasan

Diskon dihitung dari `batches.normal_price` berdasarkan sisa hari menuju kedaluwarsa, memakai
aturan per merchant di tabel `discount_rules`. Hasilnya disimpan ke `batches.clearance_price` oleh
job harian, sehingga harga yang dilihat pembeli adalah snapshot dan tidak berubah di tengah transaksi.

## 1. Dasar perhitungan

- Basis harga: `normal_price`. **Bukan** `clearance_price` yang sudah tersimpan.
- Hasil perhitungan ditulis ke `clearance_price` oleh job harian (dan saat batch baru disimpan).
- Alasan: kalau merchant mengubah persentase, harga otomatis ikut pada siklus job berikutnya;
  pembeli tetap melihat satu angka yang stabil sampai job berikutnya.

## 2. Sumber aturan

- Aturan disimpan per merchant di `discount_rules` (kolom: `min_days`, `max_days`, `discount_pct`,
  `min_price_floor`, `is_active`).
- Kalau merchant belum punya satu pun aturan aktif, sistem memakai aturan bawaan:

| Rentang sisa hari | Persentase |
|---|---|
| 4–7 hari | 25% |
| 2–3 hari | 50% |
| 0–1 hari | 70% |
| > 7 hari | 0% (tidak masuk katalog clearance) |

## 3. Konvensi rentang

- `min_days` = batas bawah sisa hari, `max_days` = batas atas. Keduanya inklusif.
- Contoh pengisian aturan bawaan: (4,7,25), (2,3,50), (0,1,70).
- Sisa hari dihitung dengan `Batch::daysLeft()`, patokan tanggal di zona waktu Asia/Jakarta.
- Hari kedaluwarsa (H-0) masuk rentang 0–1 → diskon 70%.
- Batch dengan sisa hari negatif (sudah lewat) tidak didiskon; statusnya `expired`.

## 4. Kalau beberapa aturan cocok sekaligus

- **Tidak menumpuk.** Pilih satu aturan dengan `discount_pct` terbesar.
- Kalau persentasenya sama, pilih `min_days` terkecil (paling mendesak menang).
- Aturan dengan `is_active = false` diabaikan sepenuhnya.

## 5. Batas harga

- Rumus: `clearance_price = max(round(normal_price × (1 − discount_pct/100)), min_price_floor ?? 0)`
- `min_price_floor` adalah batas bawah harga jual setelah diskon. Kalau hasil hitungan lebih rendah
  dari floor, pakai floor.
- Kalau `min_price_floor` null, tidak ada batas bawah; harga boleh turun sampai 30% dari normal
  (tier tertinggi 70%).
- Pembulatan ke rupiah penuh (integer), bukan desimal.

## 6. Kondisi akhir batch

- `qty_available` menjadi 0 → status `sold`, baris tetap ada (dibutuhkan laporan finansial PBI-14
  dan metrik PBI-15).
- `expiry_date` sudah lewat → status `expired`, hilang dari katalog, `clearance_price` dikosongkan.
- Auto-delisting (PBI-06) dijalankan scheduler setiap hari pukul 00:05 WIB, patokan `expiry_date`
  lebih kecil dari hari ini.

## 7. Yang tidak diatur di sini

- Reservasi stok saat checkout (PBI-08).
- Diskon tambahan di luar tier (voucher, promo manual).
- Diskon untuk pembeli langganan.

## Test yang wajib lulus di PBI-04

1. Batch H-10 tidak mendapat diskon dan tidak muncul di katalog clearance.
2. Batch H-7 dapat 25%, H-3 dapat 50%, H-1 dapat 70%.
3. Merchant tanpa aturan memakai aturan bawaan (25/50/70).
4. Dua aturan cocok → yang dipakai persentase terbesar, bukan dijumlah.
5. Aturan dengan `is_active = false` tidak dipakai.
6. `min_price_floor` menahan harga: normal 10.000, diskon 70%, floor 4.000 → harga 4.000, bukan 3.000.
7. Batch kedaluwarsa tidak pernah mendapat `clearance_price` baru.
8. Merchant A tidak bisa memakai aturan milik merchant B.

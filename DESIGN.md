# DESIGN.md: Sistem Desain PanganKita

Arah desain bersama untuk mockup dan UI aplikasi. Sumber utama: mockup HTML final di `../mockupFinal/` (di luar repo, satu folder di atas `Pangankita/`; menggantikan `../mockup/` sejak 21 Desember 2026), proposal (`Proposal PPL_V01_Kelompok A-D.docx.pdf` §4.5), dan [docs/PRD.md](docs/PRD.md). Dipakai bersama aturan antislop sebagai filter kualitas; antislop tidak menggantikan dokumen ini.

Status setiap keputusan:
- **Diterapkan**: sudah ada di mockup dan menjadi acuan.
- **Rekomendasi**: usulan yang belum punya dasar keputusan tim; perlu ditinjau sebelum dianggap final.

Data di mockup selalu data contoh. Mockup tidak terhubung ke backend.

**Pembaruan tema (21 Desember 2026, PR #37).** Tema mengikuti `mockupFinal`: font Nunito dan warna utama hijau petrol, menggantikan Inter dan emerald dari mockup awal. Token dipusatkan di `resources/views/partials/head-assets.blade.php` (konfigurasi Tailwind) dan `public/css/pangankita.css`. Untuk warna dan font, baris bagian 1 dan 3 yang bertanda PR #37 yang berlaku; bagian lain yang masih menyebut kelas emerald menggambarkan halaman yang belum diperbarui di Tahap 2 UI.

## Design Read dan dial

> Reading this as: aplikasi manajemen inventaris dan marketplace clearance untuk merchant toko pangan, pembeli, dan admin, in a calm operational visual language, dial ENERGY 1 / RHYTHM 1 / MOTION 1.

Dial: ENERGY 1 / RHYTHM 1 / MOTION 1 (**Diterapkan**). Alasan: pengguna utama bekerja berulang di layar yang sama (inventaris, verifikasi, serah terima); keterbacaan dan kecepatan pindai lebih penting daripada ekspresi. Ritme seragam antarhalaman panel adalah pilihan sengaja agar pola kerja bisa dipelajari sekali.

## 1. Identitas visual

| Unsur | Keputusan | Status | Alasan |
|---|---|---|---|
| Warna utama | Hijau petrol (`brand-800` #00615F, hover `brand-900` #004A48, latar lembut `brand-50` #E6F2F2) | Diterapkan (PR #37) | Mengikuti mockupFinal; kontras putih di atas #00615F 7.30:1. Sebelumnya emerald (`emerald-700` #047857, 5.48:1), yang masih dipakai halaman yang belum masuk Tahap 2 UI. |
| Netral | `tinta` #252D2D untuk teks (14.08:1), `redup` #5F6D6D untuk teks sekunder (5.39:1), `garis` #7E8C8C hanya untuk garis (3.49:1, tidak cukup untuk teks), latar `kanvas` #F4F7F7 | Diterapkan (PR #37) | Netral kehijauan yang serasi dengan warna utama dan tetap membuat warna status menonjol. Sebelumnya slate. |
| Motif identitas | Penanda sisa hari "H-n" dan coret harga normal vs harga clearance | Diterapkan | Inti produk (FEFO dan diskon bertingkat) terlihat di setiap kartu dan tabel. |
| Logo | Monogram "PK" di kotak hijau petrol (`bg-brand-800`) | **Rekomendasi** | Placeholder dari mockup awal. Logo final belum dikonfirmasi tim (antislop R-23). |
| Gradasi | Satu gradasi `emerald-800 → emerald-700` hanya di hero katalog | Diterapkan | Menandai satu-satunya halaman pemasaran (katalog pembeli). Tidak dipakai di panel kerja. |

## 2. Palet warna

Inti: emerald (aksen dan aksi utama) + slate (netral). Warna status bersifat fungsional, hanya untuk menandai keadaan, dan selalu disertai teks (tidak pernah warna saja).

| Peran | Kelas | Kontras teks (terukur) | Dipakai untuk |
|---|---|---|---|
| Aksi utama | `bg-emerald-700` + `text-white`, hover `emerald-800` | 5.48:1 | Tombol utama, logo, item navigasi aktif |
| Sukses / terverifikasi | `bg-emerald-100` + `text-emerald-700` | 5.21:1 (di atas emerald-50) | Chip "Siap", "Terverifikasi", "Lunas" |
| Kritis / expired / error | `bg-rose-100` + `text-rose-700`; solid `bg-rose-600` + putih | 5.24:1 | H-1, Critical, pesan gagal, aksi hapus |
| Warning / data contoh | `bg-amber-100` + `text-amber-800`; solid `bg-amber-700` + putih | 6.37:1 | H-2/H-3, Warning, label "Data contoh" |
| Netral / normal | `bg-slate-100` + `text-slate-600` atau `slate-700` | 7.2:1 | Normal, Selesai |
| Teks sekunder | `text-slate-600` di atas putih/slate-50 | 7.6:1 | Keterangan, meta |
| Teks tersier | `text-slate-500` hanya di atas putih/slate-50 | 4.76:1 / 4.55:1 | Subjudul topbar, header tabel |

Larangan **Diterapkan**: `text-slate-500` di atas `bg-slate-100` (4.34:1, gagal AA). Tab tidak aktif memakai `text-slate-600`.

## 3. Tipografi

| Keputusan | Status | Alasan |
|---|---|---|
| Nunito 400 sampai 900, dimuat dari Google Fonts di `head-assets.blade.php` (`display=swap`) | Diterapkan (PR #37) | Mengikuti mockupFinal; angka rupiah dan countdown tetap memakai `tabular-nums`. Sebelumnya Inter. |
| Fallback `ui-sans-serif, system-ui, Segoe UI` | Diterapkan | Bila Google Fonts tidak terjangkau (luring), tampilan memakai font sistem dan tata letak tetap utuh. |
| Skala: `text-xs` 12px (meta, label tabel), `text-sm` 14px (isi, form, tabel), `text-base`/`lg` (judul kartu), `text-2xl` (angka statistik, judul halaman publik) | Diterapkan | Kepadatan informasi aplikasi manajemen. |
| Huruf kapital + `tracking-wide` hanya untuk header tabel dan label kartu statistik | Diterapkan | Fungsional: membedakan label dari nilai. Tidak dipakai untuk judul bagian. |
| Monospace hanya untuk nomor lot dan nomor VA | Diterapkan | Kode harus dibaca karakter per karakter. |

## 4. Spacing dan layout

- Padding halaman: `px-4` di bawah 1024px, `lg:px-6` di desktop; `py-6` (panel), `py-8` (publik). **Diterapkan**
- Jarak antarblok: `gap-4` (kartu statistik), `gap-6` (kolom utama). Padding kartu `p-4`/`p-5`. **Diterapkan**
- Satu titik fokus per layar: pada panel, tabel/daftar kerja adalah fokus; kartu statistik sebagai ringkasan. **Diterapkan**

## 5. Grid dan container

| Area | Struktur | Status |
|---|---|---|
| Panel merchant/admin | Sidebar tetap `w-64` (≥1024px) + konten lebar penuh | Diterapkan |
| Dua kolom panel | `xl:grid-cols-[1.6fr_1fr]` atau `[1.5fr_1fr]`; item grid yang memuat tabel wajib `min-w-0` | Diterapkan |
| Admin daftar + detail | `.layout-verify` (340px + sisa), `.layout-dispute` (380px + sisa) mulai 1280px | Diterapkan |
| Publik | Container `max-w-6xl` (katalog), `max-w-5xl` (checkout), `max-w-4xl` (pembayaran, pesanan) | Diterapkan |

## 6. Tombol

| Varian | Kelas inti | Pemakaian |
|---|---|---|
| Utama | `rounded-md bg-emerald-700 text-white font-semibold hover:bg-emerald-800` | Satu aksi utama per area |
| Sekunder | `rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50` | Aksi pendamping, Batal |
| Bahaya | `border-rose-300 text-rose-700 hover:bg-rose-50`; di dialog konfirmasi `bg-rose-700 text-white` | Hapus, Tolak, Catat terbuang |
| Simulasi | `bg-slate-900 text-white` | Hanya tombol yang mensimulasikan kejadian eksternal (webhook) |

Aturan **Diterapkan**: setiap tombol punya `type`; aksi memakai `<button>`, navigasi memakai `<a href>`; kursor `pointer` di semua kontrol aktif dan `not-allowed` saat nonaktif; tanpa panah dekoratif. Aksi yang mengubah data (setujui, tolak, hapus, serah terima, buat pesanan) meminta konfirmasi; aksi yang memanggil server menampilkan state "Memproses…".

## 7. Form dan input

**Diterapkan:** label terlihat di atas field (`<label for>`); `text-sm`, `border-slate-300`, `rounded-md`. Validasi saat submit memakai aturan sesuai PRD/backend (contoh: kuantitas > 0, tanggal kedaluwarsa tidak lampau, nomor lot unik, alasan tolak minimal 10 karakter, berkas legal PDF/JPG ≤ 5 MB). Error tampil di bawah field (`.field-error`, rose-700), field diberi `aria-invalid` dan `aria-describedby`, ringkasan error di atas form, fokus pindah ke field pertama yang salah. Placeholder bersifat contoh format (`nama@contoh.com`), tidak pernah berisi data yang tampak nyata atau kredensial.

## 8. Tabel dan pagination

**Diterapkan:** header `bg-slate-50 text-xs uppercase`, baris `divide-y`, nomor lot dan tanggal `whitespace-nowrap`. Tabel lebar dibungkus `.table-scroll` (scroll horizontal di tablet/mobile; halaman tidak ikut melebar). Baris kritis diberi latar `rose-50`/`amber-50` sebagai sinyal, selalu disertai chip berteks. Pagination jujur: bila data contoh hanya satu halaman, tombol Sebelumnya/Berikutnya dinonaktifkan dan teks menjelaskan alasannya.

## 9. Sidebar dan navigasi

**Diterapkan:**
- Navigasi per peran. Merchant: Dashboard, Inventaris FEFO, Tambah Batch, Aturan Diskon, Notifikasi, Serah Terima, Laporan. Admin: Verifikasi Merchant, Dispute. Pembeli: Pangan Clearance, Keranjang, Pesanan Saya. Menu peran lain tidak ditampilkan.
- Penanda halaman aktif: latar emerald-50 + teks emerald-700 + tebal, plus `aria-current="page"`.
- Di bawah 1024px (panel) atau 768px (publik), sidebar diganti tombol **Menu** yang membuka drawer: `aria-expanded`, fokus terkunci di dalam, Escape/latar/tombol Tutup menutup, fokus kembali ke tombol Menu.
- Tautan "Peta semua mockup" (`index.html`) hanya untuk peninjau.

## 10. Dashboard dan kartu statistik

**Diterapkan:** kartu statistik `rounded-xl border bg-white p-5`, label kecil uppercase, nilai `text-2xl font-bold`, warna border mengikuti makna (rose = kritis, emerald = modal terselamatkan). Delta perbandingan (mis. "+18%") hanya tampil bila periode pembandingnya disebut. Semua angka mockup berlabel data contoh (chip "Data contoh" di header, dan catatan di laporan).

## 11. Modal dan dialog

**Diterapkan:** elemen `<dialog>` native (`.mock-dialog`, lebar maks 28rem, latar gelap 45%). Tombol Batal difokuskan pertama pada dialog konfirmasi; Escape menutup; fokus kembali ke pemicu. Dipakai untuk konfirmasi, form kecil (produk baru, komplain, ulasan), dan informasi (QR besar, kontak toko, pratinjau dokumen).

## 12. Badge dan status

`.status-chip` (pill kecil, `text-xs font-semibold`) hanya untuk status nyata. **Diterapkan:**

| Status | Chip |
|---|---|
| Sisa H-1 | `bg-rose-600 text-white` |
| Sisa H-2/H-3 | `bg-amber-700 text-white` |
| Sisa ≥ H-4 | `bg-slate-100 text-slate-600` |
| Critical / Open / Ditolak | `bg-rose-100 text-rose-700` |
| Warning / Pending / Menunggu | `bg-amber-100 text-amber-800` |
| Normal / Selesai | `bg-slate-100 text-slate-600..700` |
| Terverifikasi / Siap / Resolved | `bg-emerald-100 text-emerald-700` |
| Expired | `bg-slate-800 text-white` |
| Data contoh | `bg-amber-100 text-amber-800` |

Garis kiri berwarna (`border-l-4`) hanya dipakai sebagai sinyal: tingkat urgensi di Notifikasi dan penanda item terpilih di daftar admin.

## 13. Empty, loading, dan error state

**Diterapkan** di setiap tampilan data (dashboard, inventaris, notifikasi, aturan diskon, laporan, katalog, keranjang, checkout, pembayaran, pesanan, serah terima, daftar admin):
- **Kosong**: menyebut sebab dan satu tindakan lanjut ("Keranjang masih kosong" + "Buka katalog clearance").
- **Memuat**: teks yang menyebut apa yang dimuat ("Memuat batch mendesak…").
- **Gagal**: apa yang gagal, bahwa data tidak berubah, dan tombol "Coba lagi".
- Serah terima (PBI-10) punya state lengkap: valid, format salah, tidak ditemukan, sudah dipakai, milik toko lain, gagal proses, selesai.
- Bilah "Pratinjau state (mockup)" memungkinkan peninjau berpindah state. Bilah ini bukan bagian UI aplikasi.

## 14. Breakpoint responsif: Desktop-First

Prioritas **Diterapkan**: layout dirancang dan diperiksa pertama di desktop (1280 sampai 1440px), lalu dipastikan tetap utuh di tablet dan mobile. Kelas Tailwind memakai sintaks mobile-first (kelas dasar = layar kecil, `lg:` = desktop); itu hanya sintaks, bukan prioritas desain.

| Breakpoint | Lebar | Perilaku |
|---|---|---|
| Desktop | ≥ 1280px (`xl`) | Sidebar tetap, layout dua kolom, tabel lengkap |
| Laptop | ≥ 1024px (`lg`) | Sidebar tetap, kolom kedua turun ke bawah |
| Tablet | 768 sampai 1023px | Tombol Menu + drawer; tabel scroll horizontal; nav publik tampil |
| Mobile | < 768px | Drawer untuk semua navigasi; kartu satu kolom; header boleh dua baris; target sentuh ≥ 44px |

Verifikasi: 18 halaman × 3 lebar (1440, 820, 390px) tanpa overflow horizontal (diukur via Chrome DevTools Protocol, lihat laporan audit-002).

**Konflik dengan proposal (perlu keputusan tim):** proposal SKNF-06 menyatakan antarmuka "dirancang responsif mengikuti kaidah Mobile-First Design", sedangkan arahan produk saat ini adalah Desktop-First karena pengguna utama bekerja di desktop. Mockup mengikuti arahan Desktop-First dengan kompatibilitas mobile tetap terjaga. Bunyi SKNF-06 di proposal **tidak diubah**; tim perlu menyelaraskan (mengubah SKNF-06 atau kembali ke Mobile-First).

## 15. Pola interaksi per peran

| Peran | Pola utama |
|---|---|
| Merchant (verified) | Panel dengan sidebar; tabel FEFO terurut kedaluwarsa; form batch dengan pratinjau status langsung; konfirmasi sebelum aksi permanen (catat terbuang, serah terima). Merchant pending/rejected tidak melihat menu penjualan (sesuai TD-03). |
| Admin | Pola daftar + detail: pilih item di kiri, putuskan di kanan; keputusan menolak wajib catatan; konfirmasi sebelum keputusan. |
| Pembeli | Header publik; katalog dengan filter yang langsung menyaring; keranjang dipisah per merchant; checkout mengunci stok setelah konfirmasi; countdown pembayaran; kode QR/OTP di Pesanan Saya. |

## Eksperimen gaya referensi Zoho Inventory (mockup saja)

**Status: Eksperimen**, diterapkan di mockup pada 19 November 2026 atas permintaan tim. Gaya ini **belum** diterapkan ke UI Laravel; setelah ditinjau, tim memutuskan apakah dibawa ke aplikasi. Bila disetujui, bagian ini menggantikan keputusan radius, bayangan, tab, dan hero di bagian 1 sampai 12; bila ditolak, kembalikan dari cadangan mockup.

Referensi yang dipelajari (screenshot dan computed style lewat Chrome headless): halaman fitur Zoho Inventory. Yang diambil hanya bahasa visualnya; logo, nama, teks, ilustrasi, warna merek merah, dan font Zoho **tidak** dipakai. Identitas PanganKita (warna utama, font, motif H-n, sentence case, titik tengah) tetap.

| Unsur | Gaya referensi | Penerapan di mockup |
|---|---|---|
| Radius | Kartu 0, tombol 2px | Token Tailwind di `assets/tailwind-theme.js`: `md` 2px, `lg` 3px, `xl`/`2xl` 4px; `rounded-full` tetap untuk chip status dan avatar |
| Bayangan | Tidak ada; border tipis kebiruan | `shadow-sm`/`shadow` = none; `slate-200` jadi `#dde4ef`. Drawer dan dialog tetap punya kedalaman |
| Netral | Latar putih dan abu kebiruan muda berselang-seling | `slate-50` `#f8fafd`, `slate-100` `#edf2f8`, `slate-300` `#c5cfdd` (slate-500 di slate-50 tetap ≥ 4.5:1) |
| Judul | Besar, bobot regular | `.title-display` (weight 400) untuk judul panel, hero, dan judul section index |
| Tab | Strip datar, garis bawah oranye pada item aktif | `.tab-strip` (garis `amber-600`, 3.19:1 non-teks); dipasang otomatis oleh `mock.js` pada semua grup tab dan sortir |
| Sub-navigasi | Bar sticky di bawah header | Strip urutan katalog dan bar lompat-peran di index (`.subnav`) |
| Hero | Pita lebar penuh peach → putih, judul di tengah dengan satu frasa berwarna | Katalog dan index (`from-orange-50 to-white`; frasa `emerald-700`). Menggantikan gradasi emerald di bagian 1 |
| Navigasi header publik | Teks dengan garis bawah aktif, CTA padat | Garis bawah `amber-600` pada halaman aktif; "Masuk" jadi tombol emerald padat |
| Penanda urgensi tabel | — | Baris tidak lagi diwarnai; garis kiri 3px (rose/amber) + chip H-n berteks |
| Kartu tautan | Padding lega, tautan teks "›" | Kartu index `p-7` + "Buka halaman ›"; kartu laporan di dashboard jadi kartu putih berbingkai |

Catatan antislop: meniru gaya produk populer hanya boleh bila diminta (Part 1, Clone of Popular Products); di sini diminta eksplisit. Frasa berwarna di judul hero adalah pola yang disebut generik oleh `frontend-design`; dipertahankan karena bagian dari gaya referensi yang diminta, cukup sekali per halaman.

## Konvensi prototipe (mockup)

**Diterapkan:** perilaku dipusatkan di `assets/mock.js` lewat atribut `data-*` (`data-action`, `data-confirm`, `data-mock-form`, `data-state-view`, `data-filter-for`, `data-qty`). Setiap umpan balik menyebut bahwa ini simulasi dan tidak tersimpan ke server. Nama orang memakai identitas netral (Merchant Contoh, Admin Contoh, Pembeli A/B/C); nama anggota tim tidak dipakai. Kata sandi tidak pernah terisi atau tercetak.

## Pengecualian teknis yang disengaja

- **Tailwind Play CDN** (`cdn.tailwindcss.com/3.4.16`) dimuat sinkron di `<head>` pada semua mockup. Disengaja untuk prototipe tanpa build step. Keterbatasan: butuh internet; memblokir render (antislop R-40); tidak untuk produksi. Aplikasi Laravel saat ini juga memuat Tailwind via CDN di `resources/views/layouts/app.blade.php`. **Rekomendasi**: untuk produksi, kompilasi Tailwind lewat Vite (konfigurasinya sudah ada di repo) dan hapus CDN. Belum diubah karena di luar lingkup mockup.
- **Google Fonts** dimuat lewat `@import` di CSS; bila luring, fallback font sistem.

## Rekomendasi terbuka (belum keputusan)

1. Logo final PanganKita (saat ini monogram "PK").
2. Foto produk nyata atau ilustrasi kategori (saat ini placeholder netral "Foto produk").
3. Sumber faktor konversi CO₂e untuk PBI-15 (mockup memakai 2,5 kg CO₂e/kg dengan label "perlu konfirmasi").
4. Mode gelap: tidak disediakan. Usulan: tetap terang karena dipakai di toko dengan cahaya siang; perlu konfirmasi tim.
5. Penyelarasan SKNF-06 (Mobile-First vs Desktop-First), lihat bagian 14.

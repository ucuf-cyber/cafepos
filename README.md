# CaféPos

Aplikasi kasir dan manajemen kafe berbasis web. Pelanggan pesan sendiri lewat scan QR di meja, kasir tinggal konfirmasi pembayaran, admin mengatur menu dan stok, dan owner bisa memantau omzet dari dashboard.

Dibuat dengan Laravel 11, Tailwind CSS, Alpine.js, dan Chart.js. Tampilannya mengikuti ukuran layar HP sampai desktop, dan punya mode terang serta gelap.

![Dashboard Owner](docs/screenshots/12-owner-dashboard.png)

## Latar Belakang

Di banyak kafe kecil, pesanan masih dicatat manual di kertas lalu diteruskan ke dapur. Kasir sering bolak-balik ke meja, pesanan bisa salah tulis, dan pemilik baru tahu omzet harian setelah tutup toko. Proyek ini saya buat untuk memangkas alur itu: pelanggan memesan langsung dari HP, semua pesanan tercatat di sistem, dan laporan bisa dilihat kapan saja.

## Fitur

Aplikasi punya empat jenis pengguna. Pelanggan tidak perlu login.

**Pelanggan**
- Scan QR di meja, langsung masuk ke halaman menu meja tersebut
- Cari menu, filter per kategori, pilih varian (ukuran, suhu), dan tambah catatan per menu atau per pesanan
- Menu tanpa foto otomatis memakai ilustrasi sesuai namanya
- Pilih metode bayar: cash, transfer bank, atau QRIS
- Halaman lacak pesanan yang update otomatis (polling tiap beberapa detik)
- Tombol "Saya sudah bayar" untuk QRIS dan transfer supaya kasir dapat notifikasi

**Kasir**
- Papan pesanan tiga kolom: Menunggu bayar, Diproses, Siap diantar (jadi tab di layar kecil), plus riwayat hari ini
- Notifikasi pesanan baru muncul otomatis tanpa reload manual (cek tiap 5 detik)
- Konfirmasi pembayaran, ubah status (diproses → siap → selesai), atau batalkan dengan alasan
- Hitung kembalian untuk pembayaran cash dan cetak struk 80 mm
- Stok otomatis berkurang saat pembayaran dikonfirmasi, dan kembali kalau pesanan yang sudah dibayar dibatalkan

**Admin**
- CRUD menu lengkap dengan upload foto (maks. 5 foto) dan label (Baru, Favorit, Pedas)
- Atur varian menu, misalnya ukuran atau suhu
- CRUD kategori dengan pilihan ikon
- Manajemen meja: QR code per meja tampil langsung, bisa diunduh sebagai PNG atau dicetak
- Kelola stok: restock/koreksi manual, ada riwayat perubahan stok
- Menu otomatis nonaktif kalau stok habis, dan ada peringatan kalau stok di bawah batas minimum
- Atur metode pembayaran yang aktif, upload gambar QRIS, kelola rekening bank
- Manajemen akun pengguna (admin, kasir, owner), termasuk menonaktifkan akun
- Lonceng notifikasi untuk stok kritis dan stok habis (kasir punya lonceng sendiri untuk pesanan)
- Data yang sudah punya riwayat transaksi tidak bisa dihapus, hanya dinonaktifkan

**Owner**
- Dashboard keuangan dengan filter periode (hari ini, 7 hari, 30 hari, bulan ini, dll.)
- Ringkasan total revenue, jumlah transaksi, rata-rata nilai order, beserta perbandingan dengan periode sebelumnya
- Grafik omzet harian (area/garis/batang) yang bisa diganti jadi tabel, 10 menu terlaris, omzet per kategori
- Heatmap jam ramai per hari
- Export laporan ke PDF, Excel, dan CSV
- Monitor stok (hanya lihat)

## Alur Pesanan

```
Pelanggan scan QR → pilih menu → checkout
        │
        ▼
  [Menunggu Konfirmasi] ──(kasir batalkan)──► [Dibatalkan]
        │
   kasir konfirmasi bayar, stok dipotong
        ▼
    [Diproses] → [Siap] → [Selesai]
```

Stok baru dipotong setelah kasir konfirmasi pembayaran, bukan saat pelanggan checkout. Kalau pesanan yang sudah dibayar dibatalkan, stoknya dikembalikan. Proses potong stok dan pencatatan riwayatnya dijalankan dalam satu transaksi database, jadi kalau salah satu gagal, semuanya dibatalkan.

## Tampilan

### Pelanggan (mobile)

| Menu | Lacak Pesanan |
|---|---|
| <img src="docs/screenshots/02-customer-menu.png" width="280"> | <img src="docs/screenshots/03-customer-track.png" width="280"> |

### Login & Kasir

| Login | Dashboard Kasir |
|---|---|
| ![Login](docs/screenshots/01-login.png) | ![Kasir](docs/screenshots/04-kasir-dashboard.png) |

### Admin

| Dashboard | Kelola Menu |
|---|---|
| ![Admin Dashboard](docs/screenshots/05-admin-dashboard.png) | ![Menu](docs/screenshots/06-admin-menu.png) |

| Tambah Menu | Meja & QR Code |
|---|---|
| ![Form Menu](docs/screenshots/07-admin-menu-form.png) | ![Meja](docs/screenshots/08-admin-tables.png) |

| Kelola Stok | Pengaturan Pembayaran |
|---|---|
| ![Stok](docs/screenshots/09-admin-stock.png) | ![Pembayaran](docs/screenshots/11-admin-payment.png) |

| Pengguna |
|---|
| ![Pengguna](docs/screenshots/10-admin-users.png) |

### Owner

| Dashboard Keuangan | Monitor Stok |
|---|---|
| ![Owner](docs/screenshots/12-owner-dashboard.png) | ![Stok Owner](docs/screenshots/13-owner-stock.png) |

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Backend | Laravel 11, PHP 8.2 |
| Database | MySQL 8 |
| Frontend | Blade, Tailwind CSS 3, Alpine.js, Vite |
| Grafik | Chart.js 4 |
| Ikon | Lucide (SVG lokal di `resources/icons`) |
| Font | Bricolage Grotesque dan Plus Jakarta Sans, disimpan lokal |
| Date picker | Flatpickr |
| QR Code | simplesoftwareio/simple-qrcode |
| Export PDF | barryvdh/laravel-dompdf |
| Export Excel | maatwebsite/excel |
| Olah gambar | intervention/image |

## Instalasi

Kebutuhan: PHP 8.2+, Composer, Node.js 18+, MySQL. Saya pakai Laragon di Windows, tapi XAMPP atau setup lain juga bisa.

```bash
git clone https://github.com/ucuf-cyber/cafepos.git
cd cafepos

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Buat database bernama `cafepos`, lalu sesuaikan bagian ini di `.env`:

```env
DB_DATABASE=cafepos
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi, seeder, dan link storage (untuk foto menu dan gambar QRIS):

```bash
php artisan migrate --seed
php artisan storage:link
```

Build asset lalu jalankan:

```bash
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Kalau mau ngoding sambil hot reload, jalankan `npm run dev` di terminal terpisah.

> QR meja memakai alamat yang sedang dibuka di browser. Sebelum mencetak QR, buka aplikasi lewat IP atau domain server, bukan `127.0.0.1`, supaya bisa dipindai dari HP pelanggan.

Zona waktu bawaan `Asia/Jakarta`. Ganti lewat `APP_TIMEZONE` di `.env` kalau perlu.

## Menjalankan Tes

```bash
php vendor/bin/phpunit
```

Tes memakai SQLite di memori, jadi database MySQL tidak tersentuh. Aktifkan ekstensi `pdo_sqlite` di `php.ini` dulu.

## Akun Demo

Semua password: `password`

| Role | Email |
|---|---|
| Owner | owner@cafepos.com |
| Admin | admin@cafepos.com |
| Kasir | kasir@cafepos.com |

Seeder juga mengisi 4 kategori, 14 menu, 11 meja (meja 1 sampai 10 dan VIP), 2 rekening bank, dan pengaturan pembayaran default.

Untuk mencoba sisi pelanggan, login sebagai admin, buka **Meja & QR**, lalu klik ikon **Buka menu** di salah satu meja. Atau scan QR-nya dari HP kalau HP dan laptop ada di jaringan yang sama.

## Struktur Folder

```
app/
├── Http/Controllers/
│   ├── Admin/           # menu, kategori, meja, stok, user, pengaturan
│   ├── Owner/           # dashboard keuangan, stok, export laporan
│   ├── CustomerController.php
│   ├── KasirController.php
│   ├── NotificationController.php
│   └── PaymentController.php
├── Http/Middleware/
│   └── RoleMiddleware.php   # batasi akses per role
├── Models/
└── Support/                 # ikon dan ilustrasi menu
database/
├── migrations/
└── seeders/
resources/views/
├── admin/
├── customer/
├── kasir/
├── owner/
└── layouts/
routes/web.php
```

## Rencana Pengembangan

- Notifikasi real-time pakai WebSocket (sekarang masih polling)
- Cetak struk langsung ke printer thermal (sekarang lewat dialog cetak browser)
- Tampilan khusus dapur (kitchen display)
- Integrasi payment gateway agar QRIS terverifikasi otomatis

## Lisensi

MIT

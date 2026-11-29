# Sistem Restoran

Sistem manajemen restoran berbasis web: pelanggan memesan lewat **QR code di meja**, dapur dan bar menyiapkan pesanan **per menu**, kasir menerima pembayaran (tunai, transfer, **QRIS otomatis via Midtrans**), dan pemilik mengelola menu, stok, reservasi, promo, serta ulasan dari satu panel admin. Semua tampil **realtime**.

> Proyek pembelajaran/portofolio. Pembayaran QRIS berjalan di **Midtrans Sandbox** (bukan uang sungguhan).

---

## Fitur

### Pelanggan (tanpa login, lewat QR meja)
- Scan QR di meja, lihat menu, cari dan filter per kategori, lalu pesan.
- Stok dan ketersediaan menu **berubah realtime** (menu habis otomatis hilang).
- **Pelacak pesanan per menu**: setiap menu punya status sendiri (Menunggu -> Dimasak/Dibuat -> Siap diantar -> Sudah diantar), dikelompokkan Makanan dan Minuman.
- Kode promo, status pembayaran per pesanan, dan form ulasan (bintang, tag, komentar) setelah selesai makan.
- Reservasi meja dengan pilihan area **Indoor / Outdoor / VIP**.

### Dapur dan Bar
- Layar terpisah **Layar Dapur** dan **Layar Bar** (stasiun diatur per kategori).
- Kolom *Baru -> Dimasak -> Siap diantar*, kartu per pesanan dan kategori, timer, dan **bunyi notifikasi** saat pesanan baru masuk.
- Tombol per kelompok (semua menu sekaligus) atau **per menu** untuk mengantar satu-satu seperti di restoran sungguhan.
- Status pesanan dihitung otomatis dari status menu-menunya.

### Kasir
- Tagihan (*bill*) per meja yang menggabungkan pesanan belum lunas.
- Pembayaran **tunai** (dengan kembalian), **transfer bank** (bank + nomor referensi wajib + konfirmasi mutasi), dan **QRIS otomatis** (Midtrans, status lunas terdeteksi otomatis).
- Proteksi: pembayaran atomik/idempoten (tidak bisa lunas dua kali), pengecekan selisih nominal QRIS.

### Pemilik / Admin (Filament)
- Dasbor, kelola menu dan kategori, **stok dan riwayat stok**, notifikasi stok menipis (lonceng realtime).
- Kode promo (persen/nominal, minimal belanja, kuota, masa berlaku; otomatis nonaktif saat kedaluwarsa).
- Reservasi (hold 30 menit, toleransi telat 15 menit, penugasan meja otomatis per area).
- Ulasan pelanggan (tampil/sembunyikan, statistik rating).
- Peran: `owner`, `cashier`, `kitchen`.

---

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3 |
| Admin panel | Filament 5 |
| UI interaktif | Livewire 4 (class components), Alpine.js |
| Realtime | Laravel Reverb + Echo (WebSocket) |
| Database | MySQL |
| Styling | Tailwind CSS v4 (Vite) |
| Pembayaran | Midtrans Core API (QRIS, Sandbox) |
| QR code | BaconQrCode |

---

## Prasyarat

- PHP **8.3+** dengan ekstensi umum Laravel (`mbstring`, `openssl`, `pdo_mysql`, `curl`, dan sebagainya)
- Composer
- Node.js 20+ dan npm
- MySQL 8 / MariaDB
- Akun **Midtrans Sandbox** (gratis) untuk fitur QRIS

Di Windows, paket seperti [Laragon](https://laragon.org/) memudahkan pemasangan PHP, MySQL, dan Composer.

---

## Instalasi

```bash
# 1. Clone repo
git clone https://github.com/USERNAME/NAMA-REPO.git
cd NAMA-REPO

# 2. Pasang dependensi
composer install
npm install

# 3. Salin dan isi konfigurasi
cp .env.example .env
php artisan key:generate

# 4. Buat database "restoran" di MySQL, lalu migrasi
php artisan migrate
# php artisan db:seed      # jika seeder tersedia

# 5. Tautan storage (untuk foto menu)
php artisan storage:link
```

### Konfigurasi `.env`

```env
APP_NAME=Restoran
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_DATABASE=restoran
DB_USERNAME=root
DB_PASSWORD=

# Lokal: sync supaya notifikasi langsung jalan tanpa queue worker
QUEUE_CONNECTION=sync

# Realtime
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=
REVERB_APP_KEY=
REVERB_APP_SECRET=
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http

# Midtrans Sandbox (dashboard.sandbox.midtrans.com -> Settings -> Access Keys)
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
```

> **Peringatan:** jangan pernah meng-commit file `.env` atau menempel Server Key di kode atau screenshot. Kalau tidak sengaja bocor, buat ulang key di dashboard Midtrans.

---

## Menjalankan (lokal)

Buka **4 terminal** dan jalankan masing-masing:

```bash
php artisan serve                 # aplikasi  -> http://127.0.0.1:8000
npm run dev                       # Vite (aset dan hot reload)
php artisan reverb:start          # WebSocket (update realtime)
php artisan schedule:work         # tugas terjadwal (reservasi, promo kedaluwarsa)
```

| Halaman | URL |
|---|---|
| Panel admin | `/admin` |
| Layar Dapur / Bar | `/admin/dapur`, `/admin/bar` |
| Menu pelanggan | `/meja/{token}` (dari QR meja) |
| Cetak QR meja | dari panel admin -> Meja |

---

## Menguji QRIS (Sandbox)

1. Di kasir: **Terima pembayaran -> QRIS** (QR muncul di modal).
2. Buka **Midtrans QRIS Simulator**: `https://simulator.sandbox.midtrans.com/qris/index`.
3. Tempel URL gambar QR transaksi tersebut, lalu **Scan QR -> Pay**.
4. Kembali ke kasir: status berubah menjadi **Lunas** otomatis (polling).

QR sandbox tidak bisa dibayar dengan aplikasi e-wallet/m-banking sungguhan.

---

## Aturan Bisnis Penting

- **Tagihan (Bill)** adalah satuan pembayaran per meja. Pesanan yang belum lunas digabung dalam satu tagihan.
- Status **menu** berjalan per item; status **pesanan** = menu yang paling tertinggal.
- Item pesanan menyimpan *snapshot* nama dan harga saat dipesan.
- Stok hanya berubah lewat pergerakan stok (`stock_movements`), sehingga ada riwayat.
- Status meja: *Tersedia -> Dipesan -> Terisi -> Dibersihkan*.
- Reservasi: minimal 1 jam sebelumnya, maksimal 30 hari, hold 30 menit, toleransi telat 15 menit.
- Satu ulasan per kunjungan meja.

---

## Struktur Singkat

```
app/
  Enums/                 # OrderStatus, PaymentMethod, Station, TableStatus, ...
  Filament/
    Pages/               # KitchenDisplay, BarDisplay, Dashboard
    Resources/           # Bills, Menu, Meja, Reservasi, Promo, Ulasan, ...
  Livewire/              # CustomerMenu, OrderTracker, QrisPayment, ReviewForm, ...
  Models/                # Order, OrderItem, Bill, DiningTable, ...
  Services/              # MidtransQris, StockService
resources/views/         # Blade (pelanggan, Filament, Livewire)
database/migrations/
```

---

## Tangkapan Layar

> Tambahkan gambar ke folder `docs/screenshots/` lalu tautkan di sini.

| Menu pelanggan | Layar Dapur | Kasir |
|---|---|---|
| ![menu](docs/screenshots/menu.png) | ![dapur](docs/screenshots/dapur.png) | ![kasir](docs/screenshots/kasir.png) |

---

## Pengembangan Lanjutan

- Aplikasi mobile (Flutter / PWA) dengan lapisan REST API (Sanctum).
- Midtrans **webhook** sebagai pelengkap polling untuk deployment online.
- Queue worker dan Reverb sebagai service di server produksi.
- Grafik dasbor (jam ramai, metode pembayaran, menu terlaris), shift staf, dan program loyalitas.

---

## Lisensi

Tentukan lisensi proyek ini (misalnya MIT) dan tambahkan file `LICENSE`.

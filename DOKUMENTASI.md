# Dokumentasi Aplikasi Inventaris

Aplikasi web pencatatan stok barang gudang: data barang, kategori, dan riwayat
transaksi masuk/keluar, dengan dua level pengguna (**admin** dan **staf**).

Prinsip utama aplikasi ini: **stok tidak pernah diubah manual.** Angka stok hanya
berubah lewat pencatatan transaksi masuk atau keluar, sehingga setiap perubahan
selalu punya jejak siapa, kapan, dan berapa.

---

## 1. Teknologi yang Dipakai

| Bagian | Teknologi | Versi |
|---|---|---|
| Framework | Laravel | 12.77 |
| Bahasa | PHP | ^8.2 |
| Database | MySQL | 5.7+ / MariaDB |
| Autentikasi | Laravel Breeze (Blade) | ^2.4 |
| Template | Blade | — |
| CSS | Tailwind CSS | ^3.1 |
| JS interaktif | Alpine.js | ^3.4 |
| Build tool | Vite | ^7.0 |
| PDF | barryvdh/laravel-dompdf | ^3.1 |
| Testing | PHPUnit | ^11.5 |

Bahasa antarmuka Indonesia (`APP_LOCALE=id`, paket `laravel-lang/common`).
Font `Poppins` dan warna kustom `brand-*` didefinisikan di `tailwind.config.js`.

---

## 2. Cara Menjalankan

### 2.1 Prasyarat

- PHP 8.2+ (di mesin ini: XAMPP, `C:\xampp\php\php.exe`)
- Composer 2
- Node.js 18+ dan npm
- MySQL yang sedang berjalan (nyalakan **MySQL** di XAMPP Control Panel)

### 2.2 Setup pertama kali (mesin baru / database kosong)

```bash
cd d:/inventaris

# 1. Buat database kosong bernama "inventaris" (lewat phpMyAdmin
#    atau perintah di bawah)
mysql -u root -e "CREATE DATABASE IF NOT EXISTS inventaris"

# 2. Install dependency, siapkan .env, generate key, jalankan migrasi, build asset
composer setup

# 3. Isi data contoh (2 akun + 4 kategori + 8 barang + transaksi)
php artisan db:seed
```

`composer setup` menjalankan berurutan: `composer install` → menyalin
`.env.example` ke `.env` kalau belum ada → `php artisan key:generate` →
`php artisan migrate --force` → `npm install` → `npm run build`.

### 2.3 Menjalankan harian

Cara paling praktis — satu perintah, empat proses sekaligus:

```bash
composer dev
```

Itu menyalakan `php artisan serve` + `queue:listen` + `pail` (log viewer) +
`npm run dev` secara paralel lewat `concurrently`. Tekan `Ctrl+C` untuk
mematikan semuanya.

Atau manual, dua terminal terpisah:

```bash
# Terminal 1 — web server
php artisan serve          # http://127.0.0.1:8000

# Terminal 2 — asset dev server (hot reload)
npm run dev                # http://127.0.0.1:5173
```

Lalu buka **http://127.0.0.1:8000**. URL `/` otomatis redirect ke `/dashboard`,
dan kalau belum login akan dilempar ke halaman login.

### 2.4 Akun untuk login

Data seed membuat dua akun:

| Email | Password | Role |
|---|---|---|
| `admin@inventaris.test` | `admingudang` | admin |
| `staf@inventaris.test` | `stafgudang` | staf |

> Database sudah dijalankan `migrate:fresh --seed`, jadi password di atas persis
> sama dengan yang ada di `DatabaseSeeder.php`. Docblock di baris 15 seeder itu
> masih menulis `"password"` untuk keduanya — itu komentarnya yang keliru, bukan
> nilai yang dipakai kodenya.

### 2.5 Build untuk produksi

```bash
npm run build                 # compile asset ke public/build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Di produksi, arahkan document root web server ke folder `public/`, bukan ke
root project.

### 2.6 Menjalankan test

```bash
php artisan test              # atau: composer test
```

Status saat ini: **47 test lolos, 145 assertion.** Test memakai SQLite
in-memory (lihat `phpunit.xml`), jadi tidak menyentuh database MySQL-mu.

Setiap `<env>` di `phpunit.xml` memakai `force="true"`. Tanpa itu PHPUnit tidak
menimpa variabel environment yang sudah ada, sehingga test bisa diam-diam jatuh
ke database asli dan `RefreshDatabase` akan menghapusnya.

---

## 3. Struktur Folder

```
d:/inventaris
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/                      # bawaan Breeze (login, reset password, dll)
│   │   │   ├── DashboardController.php    # ringkasan stok di halaman utama
│   │   │   ├── ItemController.php         # CRUD barang + pencarian/filter
│   │   │   ├── CategoryController.php     # CRUD kategori
│   │   │   ├── StockTransactionController.php  # catat & lihat transaksi
│   │   │   ├── UserController.php         # kelola akun (khusus admin)
│   │   │   ├── ReportController.php        # export CSV & PDF
│   │   │   └── ProfileController.php      # ubah profil sendiri
│   │   ├── Middleware/
│   │   │   └── EnsureUserIsAdmin.php      # alias "admin", 403 kalau bukan admin
│   │   └── Requests/                      # form request bawaan Breeze
│   ├── Models/
│   │   ├── User.php                       # + isAdmin(), relasi stockTransactions
│   │   ├── Category.php
│   │   ├── Item.php                       # inti logika stok: recordTransaction()
│   │   └── StockTransaction.php           # konstanta IN / OUT
│   ├── Providers/AppServiceProvider.php
│   └── View/Components/                   # komponen layout AppLayout & GuestLayout
│
├── bootstrap/app.php                      # registrasi routing + alias middleware "admin"
│
├── config/                                # konfigurasi Laravel (app, database, auth, dll)
│
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php      # users + password_reset_tokens + sessions, plus kolom role
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_12_16_000001_create_categories_table.php
│   │   ├── 2026_12_16_000002_create_items_table.php
│   │   └── 2026_12_16_000003_create_stock_transactions_table.php
│   ├── factories/                         # untuk testing
│   └── seeders/DatabaseSeeder.php         # data contoh
│
├── lang/id/ + lang/id.json                # terjemahan Indonesia
│
├── public/                                # document root; index.php, build/, favicon
│
├── resources/
│   ├── css/app.css                        # Tailwind + komponen kustom (.panel, .btn, .field)
│   ├── js/app.js                          # bootstrap Alpine.js
│   └── views/
│       ├── layouts/app.blade.php          # layout utama (sidebar + topbar)
│       ├── layouts/guest.blade.php        # layout halaman login
│       ├── components/                    # komponen Blade kecil (avatar, modal, icon, dll)
│       │     stock-chart (grafik SVG) · export-menu · skeleton
│       ├── reports/                       # template PDF (CSS sendiri, bukan Tailwind)
│       ├── auth/                          # halaman login & reset password
│       ├── dashboard.blade.php
│       ├── items/      (index, show, form)
│       ├── categories/ (index, form)
│       ├── transactions/ (index, form)
│       ├── users/      (index, form)
│       └── profile/
│
├── routes/
│   ├── web.php                            # semua route aplikasi
│   ├── auth.php                           # route autentikasi Breeze
│   └── console.php
│
├── storage/                               # log, cache, view terkompilasi
├── tests/
│   ├── Feature/InventoryTest.php          # 8 test: CRUD barang & kategori, hak akses
│   ├── Feature/StockTransactionTest.php   # 7 test: masuk/keluar, stok kurang, filter
│   ├── Feature/UserManagementTest.php     # 6 test: kelola akun, proteksi diri sendiri
│   ├── Feature/CorrectionTest.php         # 5 test: koreksi transaksi
│   ├── Feature/Auth/                      # test bawaan Breeze
│   └── Unit/
│
├── .env                                   # konfigurasi lokal (TIDAK ikut git)
├── composer.json                          # script setup / dev / test
├── package.json
├── tailwind.config.js                     # warna brand & font Poppins
└── vite.config.js
```

---

## 4. Struktur Database

### Tabel `users`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| name | string | |
| email | string unique | dipakai untuk login |
| password | string | otomatis di-hash (`'password' => 'hashed'`) |
| role | string | `admin` atau `staf`, default `staf` |
| remember_token, timestamps | | |

### Tabel `categories`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| name | string unique | |
| description | text nullable | |

### Tabel `items`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| code | string unique | kode / SKU, mis. `BRG-001` |
| name | string | |
| category_id | FK → categories | `restrictOnDelete` |
| unit | string(20) | pcs, box, rim, botol, unit |
| **stock** | unsigned int | **hanya diubah lewat transaksi** |
| min_stock | unsigned int | ambang batas "stok menipis" |
| location | string nullable | mis. "Rak A1" |
| description | text nullable | |

### Tabel `stock_transactions`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| item_id | FK → items | `restrictOnDelete` |
| user_id | FK → users | pencatat transaksi |
| type | enum(`in`,`out`) | masuk / keluar |
| quantity | unsigned int | |
| date | date | tanggal transaksi (tidak boleh masa depan) |
| note | string nullable | keterangan |

Index gabungan `(item_id, date)` untuk mempercepat tampilan riwayat per barang.

### Relasi

```
User  1 ──< StockTransaction >── 1  Item  >── 1  Category
```

- `Category hasMany Item`
- `Item belongsTo Category`, `Item hasMany StockTransaction`
- `StockTransaction belongsTo Item`, `belongsTo User`
- `User hasMany StockTransaction`

Semua foreign key memakai `restrictOnDelete`, artinya baris induk tidak bisa
dihapus selama masih dipakai. Ini yang menjaga riwayat tetap utuh.

---

## 5. Daftar Route

| Method | URL | Nama | Akses |
|---|---|---|---|
| ANY | `/` | — | redirect ke `/dashboard` |
| GET | `/dashboard` | `dashboard` | admin + staf |
| GET | `/items` | `items.index` | admin + staf |
| GET | `/items/{item}` | `items.show` | admin + staf |
| GET | `/items/create` | `items.create` | **admin** |
| POST | `/items` | `items.store` | **admin** |
| GET | `/items/{item}/edit` | `items.edit` | **admin** |
| PUT/PATCH | `/items/{item}` | `items.update` | **admin** |
| DELETE | `/items/{item}` | `items.destroy` | **admin** |
| GET | `/categories` | `categories.index` | **admin** |
| GET | `/categories/create` | `categories.create` | **admin** |
| POST | `/categories` | `categories.store` | **admin** |
| GET | `/categories/{id}/edit` | `categories.edit` | **admin** |
| PUT/PATCH | `/categories/{id}` | `categories.update` | **admin** |
| DELETE | `/categories/{id}` | `categories.destroy` | **admin** |
| GET | `/transactions` | `transactions.index` | admin + staf |
| GET | `/transactions/create` | `transactions.create` | admin + staf |
| GET | `/transactions/create?koreksi={id}` | — | admin + staf (form koreksi) |
| POST | `/transactions` | `transactions.store` | admin + staf |
| GET | `/users` | `users.index` | **admin** |
| GET | `/users/create` | `users.create` | **admin** |
| POST | `/users` | `users.store` | **admin** |
| GET | `/users/{user}/edit` | `users.edit` | **admin** |
| PUT/PATCH | `/users/{user}` | `users.update` | **admin** |
| DELETE | `/users/{user}` | `users.destroy` | **admin** |
| GET | `/laporan/barang` | `reports.items` | admin + staf |
| GET | `/laporan/transaksi` | `reports.transactions` | admin + staf |
| GET/PATCH | `/profile` | `profile.edit` / `profile.update` | admin + staf |
| — | `/login`, `/logout`, `/forgot-password`, … | | lihat `routes/auth.php` |
| GET | `/up` | — | health check bawaan Laravel |

Transaksi sengaja **tidak punya route edit/destroy**. Koreksi kesalahan input
dilakukan dengan mencatat transaksi kebalikannya, bukan dengan mengubah atau
menghapus riwayat.

---

## 6. Hak Akses (Role)

Pengecekan role dilakukan oleh middleware `EnsureUserIsAdmin`, terdaftar dengan
alias `admin` di `bootstrap/app.php`. Kalau bukan admin, responsnya `403 Halaman
ini khusus admin.`

| Fitur | Admin | Staf |
|---|:--:|:--:|
| Lihat dashboard | ✅ | ✅ |
| Lihat daftar & detail barang | ✅ | ✅ |
| Catat transaksi masuk/keluar | ✅ | ✅ |
| Lihat riwayat transaksi | ✅ | ✅ |
| Ubah profil sendiri | ✅ | ✅ |
| Export laporan (CSV & PDF) | ✅ | ✅ |
| Koreksi transaksi | ✅ | ✅ |
| Tambah/ubah/hapus barang | ✅ | ❌ |
| Kelola kategori | ✅ | ❌ |
| Kelola akun pengguna | ✅ | ❌ |

Di `routes/web.php`, grup `admin` sengaja didaftarkan **sebelum**
`items.index`/`items.show`, supaya URL `/items/create` tidak keburu tertangkap
sebagai `/items/{item}`.

---

## 7. Alur Kerja Fitur Utama

### 7.1 Dashboard (`DashboardController`)

Satu action `__invoke()` yang menyiapkan:

- `totalItems` — jumlah jenis barang
- `totalStock` — total seluruh stok
- `quickCategories` — 3 kategori dengan barang terbanyak (masing-masing 4 contoh barang)
- `lowStockItems` — barang dengan `stock <= min_stock`, lewat scope `Item::lowStock()`
- `lastTransaction` — transaksi terakhir
- `recentTransactions` — 8 transaksi terbaru

### 7.2 Daftar Barang (`ItemController@index`)

Mendukung tiga filter yang bisa digabung dan tetap menempel di pagination
(`withQueryString()`):

- `?q=` — cari di `name` **atau** `code`
- `?category=` — filter per kategori
- `?low=1` — hanya barang yang stoknya menipis

Diurutkan berdasarkan `code`, 15 baris per halaman.

**Pencarian langsung (live search).** Khusus kolom cari, hasil diperbarui sambil
mengetik tanpa menekan **Terapkan** dan tanpa memuat ulang halaman. Filter
kategori dan "stok menipis" tetap butuh Terapkan seperti biasa.

Cara kerjanya ada di `resources/js/live-search.js`:

1. Setiap ketukan tombol di-*debounce* 300 ms, lalu URL yang sama persis dengan
   hasil Terapkan di-`fetch`.
2. Potongan HTML ber-atribut `[data-search-results]` dari respons itu menggantikan
   isi area hasil. Karena yang dipakai render server yang sama, tampilan live
   search dijamin identik dengan hasil submit biasa — tidak ada endpoint JSON
   terpisah dan tidak ada tabel yang dirakit ulang di sisi klien.
3. URL ikut diperbarui lewat `history.replaceState`, jadi refresh dan bookmark
   tetap menunjuk hasil yang sedang dilihat. `pushState` tidak dipakai karena
   akan menumpuk satu entri riwayat per ketukan tombol.
4. Tautan **Export** ditulis ulang mengikuti filter yang aktif. Tanpa langkah ini
   tautan itu akan membawa filter lama dan mengunduh laporan yang salah diam-diam.
5. Permintaan lama dibatalkan (`AbortController`) supaya balasan yang datang
   terlambat tidak menimpa hasil yang lebih baru.

**Kotak cari di header.** Layout punya kotak "Cari barang..." di bar atas yang
muncul di semua halaman sebagai pintasan menuju daftar barang. Di halaman Daftar
Barang sendiri kotak itu disembunyikan (`@unless (request()->routeIs('items.index'))`),
karena di sana sudah ada kolom Cari pada baris filter dengan tujuan dan parameter
yang sama persis — menampilkan keduanya hanya menduplikasi kontrol yang sama.
Logo tetap di kiri dan ikon kanan tetap dipaksa ke kanan oleh `ms-auto`, jadi
tidak ada elemen header lain yang bergeser.

Ini peningkatan bertahap: form tetap form GET biasa. Kalau JavaScript mati atau
`fetch` gagal (offline, sesi habis), kode jatuh kembali ke submit biasa sehingga
tombol Terapkan bekerja persis seperti sebelumnya.

### 7.3 Tambah Barang (`ItemController@store`)

Barang baru boleh diisi **stok awal**. Nilai itu tidak ditulis langsung ke kolom
`stock`, melainkan dicatat sebagai transaksi masuk bertanda `"Stok awal"`,
sehingga tetap muncul di riwayat. Seluruh proses dibungkus satu DB transaction.

### 7.4 Catat Transaksi (`StockTransactionController@store`)

Validasi:
- `type` wajib `in` atau `out`
- `item_id` wajib ada di tabel `items`
- `quantity` integer, minimal 1, maksimal 1.000.000
- `date` wajib tanggal dan `before_or_equal:today`
- `note` opsional, maks 255 karakter

Setelah lolos validasi, eksekusi diserahkan ke `Item::recordTransaction()`.

### 7.5 Inti Logika Stok — `Item::recordTransaction()`

Ini bagian terpenting dari aplikasi:

```php
public function recordTransaction(string $type, int $quantity, User $user, ?string $date = null, ?string $note = null): StockTransaction
{
    return DB::transaction(function () use (...) {
        // 1. Kunci baris barang supaya aman dari input bersamaan
        $item = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();

        // 2. Barang keluar tidak boleh melebihi stok yang ada
        if ($type === StockTransaction::OUT && $quantity > $item->stock) {
            throw ValidationException::withMessages([
                'quantity' => "Stok {$item->name} tidak cukup (tersisa {$item->stock} {$item->unit}).",
            ]);
        }

        // 3. Perbarui stok
        $item->stock += $type === StockTransaction::IN ? $quantity : -$quantity;
        $item->save();

        // 4. Simpan riwayatnya
        return $item->transactions()->create([...]);
    });
}
```

Tiga jaminan yang diberikan method ini:

1. **`lockForUpdate()`** — kalau dua orang mencatat transaksi untuk barang yang
   sama di saat bersamaan, yang kedua menunggu yang pertama selesai. Tanpa ini
   stok bisa salah hitung (*race condition*).
2. **`DB::transaction()`** — perubahan stok dan pencatatan riwayat berhasil
   bersama-sama atau gagal bersama-sama. Tidak mungkin stok berubah tanpa ada
   riwayatnya.
3. **`ValidationException`** — kalau stok tidak cukup, Laravel otomatis
   mengembalikan user ke form dengan pesan error menempel di field *jumlah*.

### 7.6 Proteksi Penghapusan

Data yang sudah punya jejak tidak bisa dihapus begitu saja:

| Aksi | Ditolak kalau |
|---|---|
| Hapus barang | barang sudah punya riwayat transaksi |
| Hapus kategori | masih ada barang memakai kategori itu |
| Hapus akun | akun sendiri, atau akun itu pernah mencatat transaksi |
| Turunkan role sendiri | admin tidak bisa men-*downgrade* dirinya jadi staf |

Dua aturan terakhir mencegah admin mengunci dirinya sendiri keluar dari menu
admin. Untuk menonaktifkan staf yang sudah punya riwayat, cukup ganti
password-nya.

### 7.7 Kelola Akun (`UserController`)

- Password baru wajib minimal 8 karakter dan harus dikonfirmasi (`confirmed`)
- Saat mengedit, kolom password boleh dikosongkan — password lama dipertahankan
- Email wajib unik dan huruf kecil

---

## 8. Konfigurasi `.env`

Yang penting untuk aplikasi ini:

```ini
APP_NAME=Inventaris
APP_ENV=local
APP_KEY=base64:...          # dibuat oleh php artisan key:generate
APP_DEBUG=true              # WAJIB false di produksi
APP_URL=http://localhost
APP_TIMEZONE=Asia/Jakarta   # WAJIB: kalau UTC, jam meleset 7 jam
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventaris
DB_USERNAME=root
DB_PASSWORD=                # kosong untuk XAMPP default

SESSION_DRIVER=database     # session disimpan di tabel sessions
QUEUE_CONNECTION=database
```

File `.env` tidak ikut ke repository. Patokannya ada di `.env.example`.

---

## 9. Perintah Artisan yang Sering Dipakai

| Perintah | Fungsi |
|---|---|
| `php artisan serve` | jalankan web server development |
| `php artisan migrate` | jalankan migrasi yang belum dieksekusi |
| `php artisan migrate:status` | lihat migrasi mana saja yang sudah jalan |
| `php artisan migrate:fresh --seed` | **hapus semua tabel**, buat ulang, isi data contoh |
| `php artisan db:seed` | isi data contoh saja |
| `php artisan route:list --except-vendor` | daftar route aplikasi |
| `php artisan tinker` | REPL untuk menguji query/model |
| `php artisan test` | jalankan seluruh test |
| `php artisan optimize:clear` | bersihkan semua cache (config, route, view) |
| `php artisan pail` | pantau log secara langsung |
| `./vendor/bin/pint` | rapikan format kode PHP |

---

## 10. Troubleshooting

| Gejala | Penyebab & solusi |
|---|---|
| `SQLSTATE[HY000] [2002]` | MySQL belum jalan — nyalakan MySQL di XAMPP Control Panel |
| `Unknown database 'inventaris'` | Database belum dibuat — `CREATE DATABASE inventaris` di phpMyAdmin |
| Halaman tampil tanpa style | Vite belum jalan — jalankan `npm run dev`, atau `npm run build` untuk mode statis |
| `No application encryption key` | Jalankan `php artisan key:generate` |
| Login ditolak padahal password benar | Password di database berbeda dari seeder — `php artisan migrate:fresh --seed` |
| Halaman 403 "khusus admin" | Login dengan akun berrole `admin` |
| Perubahan config tidak terbaca | `php artisan optimize:clear` |
| Port 8000 sudah dipakai | `php artisan serve --port=8001` |
| Jam di aplikasi meleset 7 jam | `APP_TIMEZONE=Asia/Jakarta` belum ada di `.env`, lalu `php artisan config:clear` |
| Transaksi hari ini ditolak di pagi buta | Sama: timezone masih UTC |
| CSV berantakan di Excel | Buka lewat Excel (bukan Notepad). Berkasnya sudah ber-BOM UTF-8 dan pemisah titik koma |
| Butuh .xlsx asli, bukan CSV | Aktifkan `extension=zip` di `C:\xampp\php\php.ini`, lalu pasang `maatwebsite/excel` |

---

## 11. Export Laporan

Dua titik export, keduanya di tombol **Export** pada pojok kanan halaman:

| Halaman | CSV | PDF |
|---|---|---|
| Daftar Barang | `/laporan/barang?format=csv` | `?format=pdf` |
| Riwayat Transaksi | `/laporan/transaksi?format=csv` | `?format=pdf` |

**Filter yang sedang aktif ikut terbawa.** Kalau layar sedang menampilkan
"kategori ATK + stok menipis", itu juga isi berkas yang terunduh. Jaminannya
bukan dari kode yang disalin dua kali, melainkan dari `scopeFilter()` di
`Item` dan `StockTransaction` yang dipakai bersama oleh halaman daftar dan
`ReportController`.

**Kenapa CSV, bukan .xlsx?** PhpSpreadsheet (di balik `maatwebsite/excel`)
butuh ekstensi PHP `zip`, yang di XAMPP ini nonaktif. CSV dibuka langsung oleh
Excel, tidak menambah dependency, dan di-stream baris per baris sehingga export
ribuan baris tidak menghabiskan memori. Berkasnya memakai BOM UTF-8 dan pemisah
titik koma supaya huruf beraksen dan kolomnya benar di Excel versi Indonesia.

Kalau nanti `.xlsx` asli memang dibutuhkan: aktifkan `extension=zip` di
`C:\xampp\php\php.ini` (hapus tanda `;`), lalu pasang `maatwebsite/excel`.

PDF dibuat dengan dompdf, lengkap dengan kop, ringkasan angka, dan nomor
halaman. Templatenya di `resources/views/reports/` memakai CSS sendiri — dompdf
tidak menjalankan build frontend, jadi Tailwind tidak berlaku di sana.

---

## 12. Grafik Pergerakan Stok

Grouped column SVG di dashboard, 14 hari terakhir, dirender di server. Tanpa
library chart: nol tambahan di bundle JS dan tetap tampil walau JS mati.

Keputusan yang perlu diketahui sebelum mengubahnya:

- **Satu sumbu Y saja.** Masuk dan keluar mengukur hal yang sama, jadi tidak ada
  alasan memakai sumbu ganda — dan sumbu ganda gampang mengarang korelasi yang
  tidak ada di datanya.
- **Warna mengikuti semantik aplikasi**: emerald = masuk, orange = keluar, sama
  seperti badge dan tombol. Pasangan ini lolos uji colorblind (deutan ΔE 11,5;
  penglihatan normal ΔE 28,4), tetapi kontrasnya terhadap latar putih di bawah
  3:1. Karena itu ada **"Lihat angkanya"** di bawah grafik yang membuka tabel
  berisi nilai lengkap — nilainya tidak pernah hanya bergantung pada warna.
- **Jumlah tick sumbu Y boleh 4 atau 5**, dipilih yang paling pas. Dengan 4 tick
  mati, puncak 47 akan memaksa batas sumbu ke 80 dan separuh bidang grafik
  terbuang.
- **Hari tanpa transaksi tetap digambar** sebagai slot kosong, supaya jarak
  antarbatang tidak berbohong soal waktu.

---

## 13. Koreksi Transaksi

Riwayat tidak bisa diedit atau dihapus — itu disengaja (lihat §15). Tombol
koreksi (ikon panah balik) di setiap baris riwayat tidak melanggar aturan itu;
ia hanya **menyiapkan formulir transaksi kebalikannya**.

Alurnya: klik koreksi pada transaksi "Keluar 2 pcs Mouse Wireless" → form
terbuka sebagai **Barang Masuk 2 pcs Mouse Wireless**, dengan keterangan
`Koreksi transaksi #22 (Keluar 2 pcs, 17 Des 2026)` sudah terisi. Setelah
disimpan, stok kembali seperti semula dan **kedua catatan tetap terlihat**.

Yang dikirim lewat URL hanya ID transaksi aslinya (`?koreksi=22`). Arah, jumlah,
dan keterangan diturunkan di server dari transaksi itu, jadi tidak bisa
dimanipulasi lewat query string.

Koreksi tetap tunduk pada aturan stok: membatalkan pemasukan 10 unit yang
8 unitnya sudah terpakai akan ditolak, karena stok tidak boleh minus.

---

## 14. Sistem Animasi UI

Animasi didefinisikan terpusat, bukan ditempel per halaman.

**Token** (`resources/css/app.css`) — `--dur-fast: 180ms`, `--dur-base: 260ms`,
`--dur-slow: 380ms`, easing `cubic-bezier(0.22, 0.61, 0.36, 1)`. Default
`transition` Tailwind juga diikat ke nilai ini lewat `tailwind.config.js`, jadi
setiap kelas `transition` di markup otomatis konsisten.

**Mesin** (`resources/js/animations.js`, ±2 KB, tanpa dependency) — scroll
reveal + stagger, count-up, pengisian progress bar, dan skeleton loading.

| Animasi | Cara pakai di Blade |
|---|---|
| Fade in / up / scale | kelas `anim-fade-in`, `anim-fade-up`, `anim-fade-scale` (+ `anim-delay-1..4`) |
| Scroll reveal | atribut `data-reveal` |
| Stagger | `data-stagger="60"` pada elemen induk — anaknya otomatis berurutan |
| Count up | `<span data-countup="42">42</span>` |
| Progress bar | `class="bar-fill" data-bar="75"` |
| Card lift | kelas `card-lift` |
| Sidebar active | kelas `nav-link` + `is-active` |
| Skeleton saat navigasi | `data-loading-target` pada wadah, `data-loading-form` pada form filter |
| Skeleton manual | komponen `<x-skeleton :rows="6" />` |

**Perpindahan antarhalaman** memakai View Transitions API (`@view-transition`),
yang memberi cross-fade asli di browser pendukung. Browser lain tetap mendapat
fade-in konten lewat kelas `.page-enter`, jadi tidak ada yang melihat
perpindahan yang kaku.

**Skeleton diberi jeda 280ms.** Di jaringan cepat halaman berganti dalam puluhan
milidetik; skeleton yang langsung muncul hanya akan berkedip dan justru
mengganggu. Jadi skeleton hanya tampil kalau navigasinya memang lambat.

**Reduce Motion dihormati penuh.** Kelas `js-anim` pada `<html>` dipasang oleh
skrip inline di `<head>` *hanya* kalau pengguna tidak meminta Reduce Motion.
State awal animasi (`opacity: 0`) digantung di bawah kelas itu, sehingga tanpa
JS atau dengan Reduce Motion aktif tidak ada satu pun konten yang tersembunyi —
bukan sekadar animasinya dipercepat, tapi memang tidak pernah disembunyikan.

---

## 15. Ringkasan Keputusan Desain

Beberapa hal yang sengaja dibuat begitu, bukan karena belum sempat dikerjakan:

1. **Stok hanya bisa berubah lewat transaksi.** Tidak ada form "edit stok".
   Konsekuensinya, angka stok di `items.stock` selalu bisa ditelusuri ke
   kumpulan baris di `stock_transactions`.
2. **Transaksi tidak bisa diedit atau dihapus.** Riwayat bersifat *append-only*;
   koreksi dilakukan dengan transaksi kebalikannya (§13). Tombol koreksi hanya
   menyiapkan formulirnya — ia tidak menghapus apa pun.
3. **Stok awal pun berupa transaksi masuk.** Supaya aturan nomor 1 tidak punya
   pengecualian.
4. **`restrictOnDelete` di semua foreign key.** Database ikut menjaga, tidak
   hanya kode aplikasi.
5. **Dua role saja.** Cukup untuk membedakan "yang mengatur data master" dan
   "yang mencatat keluar-masuk barang"; tidak perlu sistem permission penuh.
6. **Export mengikuti filter layar.** Supaya "export" tidak pernah berarti data
   lain, logika filternya dipakai bersama lewat `scopeFilter()` di model — bukan
   disalin ke dua tempat yang cepat atau lambat akan berbeda.

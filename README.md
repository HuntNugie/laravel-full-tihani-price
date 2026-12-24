# TIHANI PRICE

**Product Costing, Pricing & Tax Estimation**

Aplikasi web berbasis **Laravel MVC** untuk membantu **CV. Tihani Mafaza Bandung** (perusahaan pengadaan umum barang dan jasa perlengkapan sekolah, berstatus perpajakan **Non-PKP**) dalam menghitung Harga Pokok Penjualan (HPP), menentukan harga jual dasar berdasarkan target keuntungan atas **total modal pembelian**, serta menyajikan simulasi estimasi PPN secara terpisah.

---

## 1. Tujuan & Fitur Utama

1. **Autentikasi Admin Tunggal (Custom Session Auth)**
   - Login berbasis **email & kata sandi**, logout, session regeneration & invalidation, CSRF protection, rate limiting (5 percobaan/60 detik), dan provisioning akun Admin pertama secara aman via Artisan command (`php artisan tihani:create-admin`).
   - Tidak terdapat fitur Register publik, role Staff, Manajemen Pengguna, maupun Pengaturan Pajak/Aplikasi.
2. **Master Data (4 Modul Referensi)**
   - **Kategori Produk**, **Satuan Produk**, **Komponen Biaya** (`Biaya Pengadaan` / `Biaya Operasional`, tanpa nominal biaya), dan **Produk** (identitas mandiri: kode otomatis `PRD-0001` dst., nama, kategori, satuan — tanpa modal/kuantitas/hasil kalkulasi).
   - Dilengkapi pencarian, filter, pagination, modal konfirmasi hapus, dan proteksi penghapusan data yang masih digunakan relasi.
3. **Perhitungan HPP & Harga Jual Dasar**
   - Memilih produk dari Master Produk yang belum memiliki perhitungan aktif (`1 produk : maksimal 1 perhitungan aktif`, ditegakkan dengan `UNIQUE calculations.product_id`).
   - Dynamic rows komponen biaya pengadaan & operasional, live preview Vanilla JS, dan kalkulasi otoritatif di backend menggunakan **PHP `bcmath`** (`DECIMAL(15,2)` / `DECIMAL(12,2)` / `DECIMAL(7,4)`, tanpa binary floating point).
   - **Rumus inti:**
     - `Total Modal = Kuantitas × Harga Modal per Unit`
     - `Total HPP = Total Modal + Total Biaya Pengadaan + Total Biaya Operasional`
     - `HPP per Unit = Total HPP / Kuantitas`
     - `Nominal Keuntungan = Total Modal × (Target Keuntungan % / 100)` *(berdasarkan Total Modal Pembelian saja, bukan HPP)*
     - `Harga Jual Dasar Total = Total HPP + Nominal Keuntungan`
     - `Harga Jual Dasar per Unit = Harga Jual Dasar Total / Kuantitas`
   - **Simulasi Estimasi PPN Otomatis (Decision Gate `D07` — Disetujui 24 Desember 2026):**
     - Mengacu pada skenario referensi umum BKP non-mewah **PMK No. 131 Tahun 2024 Pasal 3–4** (berlaku 1 Januari 2025):
     - `DPP Nilai Lain = Harga Jual Dasar × 11/12` *(pembulatan hanya pada tampilan, tidak dibulatkan prematur saat menghitung PPN)*
     - `Estimasi PPN = DPP Nilai Lain × 12%` *(secara matematis setara `Harga Jual Dasar × 11%`)*
     - `Harga Jual Simulasi = Harga Jual Dasar + Estimasi PPN`
     - Parameter perpajakan dikelola terpusat pada `config/tax.php`. Simulasi PPN bersifat informatif (Non-PKP) dan tidak pernah mengubah HPP, nominal keuntungan, maupun Harga Jual Dasar aktual perusahaan.
   - Detail bersumber langsung dari database, **Edit / Hitung Ulang** memperbarui record aktif yang sama secara atomik (`DB::transaction`), dan **Hapus Perhitungan** mempertahankan Master Produk.
4. **Dashboard Financial Workspace (Dinamis)**
   - Desain editorial minimalis dominan putih (`#142B4F` Navy, `#D6A329` Mustard, `#FFFFFF` White), navigasi horizontal desktop + dropdown Master Data (tanpa sidebar), serta header ringkas + fixed bottom navigation + bottom sheet Master Data pada mobile.
   - Menampilkan Akumulasi HPP, Total Keuntungan, Progres Perhitungan Produk, Komposisi Biaya (horizontal stacked bar), HPP per Kategori (horizontal bar), dan Perhitungan Terbaru dari data aktual MySQL.
5. **Laporan & Ekspor (PDF & Excel)**
   - Pemilihan data per baris lintas pagination, `Pilih Semua` sesuai filter aktif, dan `Batalkan Pilihan`.
   - **Ekspor PDF** (`barryvdh/laravel-dompdf`, A4 Landscape dengan logo SVG resmi & disclaimer Non-PKP).
   - **Ekspor Excel `.xlsx`** (`maatwebsite/excel`, nilai moneter/kuantitas/persentase tersimpan sebagai angka numerik, kode produk teks, dan proteksi formula injection).

---

## 2. Technology Stack & Versi Terverifikasi

| Komponen | Teknologi & Versi Terverifikasi |
| --- | --- |
| Framework Backend | Laravel `12.78.0` (`^12.0`) |
| Bahasa Backend | PHP `8.5.4` (minimum `^8.2`, ekstensi `bcmath`, `pdo_mysql`, `gd`, `zip`, `mbstring`, `xml`, `intl`) |
| Database | MySQL `8.4.13` |
| Frontend UI | Blade Template, Bootstrap `5.3.3`, Custom CSS, Vanilla JavaScript |
| Asset Bundler | Vite `7.x` (`laravel-vite-plugin ^2.0.0`), Node.js `v24.19.0`, npm `11.17.0` |
| Ekspor PDF | `barryvdh/laravel-dompdf ^3.1` (`v3.1.2` / `dompdf 3.1.6`) |
| Ekspor Excel | `maatwebsite/excel ^4.0` (`4.0.8` / `phpoffice/phpspreadsheet 5.13.0`) |
| Testing | PHPUnit `^11.5.50` pada MySQL testing database terisolasi (`tihani_db_test`) |

---

## 3. Arsitektur MVC & Struktur Project

Aplikasi menggunakan **Laravel MVC secara langsung** tanpa Service Layer, Repository Layer, Action Layer, Livewire, Inertia, Vue.js, React, maupun API service terpisah:

```text
app/
├── Console/Commands/
│   ├── CreateAdminCommand.php                # Provisioning akun Admin aman
│   └── BackfillTaxEstimationCommand.php      # Backfill non-destruktif & idempoten PPN D07
├── Exports/CalculationReportExport.php       # Definisi workbook Excel (.xlsx)
config/
└── tax.php                                   # Parameter terpusat simulasi PPN (PMK 131/2024)
├── Http/Controllers/
│   ├── AuthController.php                    # Login/logout email, rate limit, session
│   ├── WorkspaceController.php               # Entry & Dashboard agregasi MySQL
│   ├── CategoryController.php                # CRUD Kategori Produk
│   ├── UnitController.php                    # CRUD Satuan Produk
│   ├── CostComponentController.php           # CRUD Komponen Biaya
│   ├── ProductController.php                 # CRUD Master Produk
│   ├── CalculationController.php             # Engine BCMath, CRUD & Hitung Ulang
│   └── ReportController.php                  # Laporan, seleksi data, PDF & Excel
└── Models/
    ├── User.php, Category.php, Unit.php, CostComponent.php
    └── Product.php, Calculation.php, CalculationDetail.php, CalculationTax.php
docs/                                         # ERD, Arsitektur, QA Report, User & Demo Guide
resources/
├── css/{app.css, tihani.css}                 # Bootstrap 5 + Design System TIHANI PRICE
├── js/app.js                                 # Vanilla JS (toggle, modal, live preview, selection)
└── views/                                    # Layouts, partials, components, auth, master, calculations, reports, workspace
public/
├── favicon.svg
└── images/tihani-price-{logo,logo-compact,mark}.svg
```

---

## 4. Prasyarat & Langkah Instalasi Lokal

### Prasyarat
- PHP `>= 8.3` (ekstensi `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `xml`, `zip`)
- Composer `>= 2.6`
- Node.js `>= 20` & npm `>= 10`
- MySQL `>= 8.0`

### Langkah Instalasi

1. **Clone repository:**
   ```bash
   git clone https://github.com/HuntNugie/laravel-full-tihani-price.git
   cd laravel-full-tihani-price
   ```
2. **Pasang dependency Composer & npm:**
   ```bash
   composer install
   npm install
   ```
3. **Konfigurasi file environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan kredensial database MySQL lokal Anda pada `.env` (jangan pernah commit `.env`):
   ```ini
   APP_NAME="TIHANI PRICE"
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=tihani_db
   DB_USERNAME=<user_mysql_anda>
   DB_PASSWORD=<password_mysql_anda>
   ```
4. **Buat database MySQL development & testing terpisah:**
   ```sql
   CREATE DATABASE IF NOT EXISTS tihani_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE IF NOT EXISTS tihani_db_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
5. **Jalankan migration:**
   ```bash
   php artisan migrate
   ```
6. **Seed akun Admin & data awal aplikasi:**
   ```bash
   php artisan db:seed
   ```
   *(Mengisi akun Admin melalui `AdminUserSeeder` — dapat dikustomisasi lewat `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` di `.env` — serta data kategori, satuan, komponen biaya, produk, dan 10 perhitungan aktif lengkap dengan simulasi PPN D07.)*
7. **(Bila ada data perhitungan lama tanpa simulasi PPN) Jalankan backfill non-destruktif:**
   ```bash
   php artisan tihani:backfill-tax-estimation --dry-run
   php artisan tihani:backfill-tax-estimation
   ```
   *(Mengisi simulasi PPN dari Harga Jual Dasar tersimpan secara idempoten tanpa mengubah HPP, keuntungan, atau Harga Jual Dasar historis.)*
8. **(Opsional) Membuat akun Admin tambahan secara interaktif:**
   ```bash
   php artisan tihani:create-admin
   ```
   Ikuti prompt interaktif untuk memasukkan Nama, Email unik, dan Kata Sandi (minimal 8 karakter).
9. **Bangun aset frontend (Vite) & jalankan aplikasi:**
   ```bash
   npm run build
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser (pengguna yang belum login otomatis diarahkan ke `/login`).

---

## 5. Menjalankan Automated Tests

Suite pengujian berjalan pada database testing MySQL terisolasi (`tihani_db_test`, dikonfigurasi pada `phpunit.xml`):

```bash
php artisan test
```

---

## 6. Troubleshooting

- **Error `Vite manifest not found`:** Jalankan `npm run build` (atau `npm run dev` untuk mode development).
- **Error koneksi MySQL saat `php artisan test`:** Pastikan database `tihani_db_test` sudah dibuat dan kredensial `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` di `.env` memiliki hak akses ke `tihani_db_test`.
- **Error `Call to undefined function bcadd`:** Pastikan ekstensi PHP `bcmath` terpasang dan aktif (`php -m | grep bcmath`).
- **Error DOMPDF / Excel saat ekspor:** Pastikan ekstensi PHP `gd`, `xml`, `mbstring`, dan `zip` aktif.

---

## 7. Batasan Aplikasi & Ketentuan Simulasi PPN (`M07` / `D07`)

- Aplikasi adalah alat bantu perhitungan HPP, harga jual dasar, dan simulasi pajak — **bukan** sistem akuntansi/pembukuan penuh, ERP, manajemen stok menyeluruh, manajemen supplier, atau penerbit Faktur Pajak resmi.
- **Status Estimasi PPN (`M07` — Implemented, `D07` Approved 24 Desember 2026):** CV. Tihani Mafaza berstatus **Non-PKP**. Estimasi PPN dihitung otomatis sebagai **simulasi informasi** berdasarkan Harga Jual Dasar menggunakan skenario umum BKP non-mewah **PMK No. 131 Tahun 2024** (`DPP Nilai Lain = 11/12 × Harga Jual Dasar`, `Estimasi PPN = 12% × DPP Nilai Lain`, `Harga Jual Simulasi = Harga Jual Dasar + Estimasi PPN`). Simulasi ini bukan pungutan PPN keluaran perusahaan, bukan kewajiban pajak aktual, bukan Faktur Pajak, dan tidak mencakup skenario BKP mewah, pembebasan PPN, atau PPN pembelian bahan baku.
- Dokumentasi teknis lengkap tersedia di folder [docs/](file:///home/huntnugie/Documents/laravel-back/project/tihani-price/docs):
  - [DATABASE_ERD.md](file:///home/huntnugie/Documents/laravel-back/project/tihani-price/docs/DATABASE_ERD.md)
  - [ARCHITECTURE_AND_ROUTES.md](file:///home/huntnugie/Documents/laravel-back/project/tihani-price/docs/ARCHITECTURE_AND_ROUTES.md)
  - [QA_AND_BLACKBOX_REPORT.md](file:///home/huntnugie/Documents/laravel-back/project/tihani-price/docs/QA_AND_BLACKBOX_REPORT.md)
  - [USER_AND_DEMO_GUIDE.md](file:///home/huntnugie/Documents/laravel-back/project/tihani-price/docs/USER_AND_DEMO_GUIDE.md)

# Architecture, Features & Route Inventory (TIHANI PRICE)

## 1. Arsitektur Aplikasi (Laravel MVC Langsung)

TIHANI PRICE dibangun sebagai aplikasi web monolitik menggunakan pola **Model-View-Controller (MVC) Laravel secara langsung** tanpa Service Layer, Repository Layer, Action Layer, Livewire, Inertia, Vue.js, React, atau API service terpisah.

- **Model (`app/Models/`):** `User`, `Category`, `Unit`, `CostComponent`, `Product`, `Calculation`, `CalculationDetail`, `CalculationTax`. Menangani `$fillable`, type casting (`decimal:2`, `decimal:4`, `hashed`), relasi Eloquent, kalkulasi simulasi PPN (`Calculation::calculateTaxSimulation` & `syncTaxSimulation` membaca `config/tax.php`), auto-kode produk (`Product::generateNextCode`), dan helper format presentasi ringan.
- **Konfigurasi Pajak (`config/tax.php`):** Sumber tunggal parameter simulasi PPN (`D07` — faktor DPP `11/12`, tarif `12%`, skenario `bkp_non_mewah_umum`, referensi `PMK No. 131 Tahun 2024`, disclaimer Non-PKP) tanpa menambah menu Pengaturan Pajak maupun Service Layer.
- **Artisan Commands (`app/Console/Commands/`):** `CreateAdminCommand` (`tihani:create-admin`) dan `BackfillTaxEstimationCommand` (`tihani:backfill-tax-estimation {--dry-run}`).
- **Controller (`app/Http/Controllers/`):**
  - `AuthController`: validasi login email/password, rate limiting, session regeneration/invalidation, logout.
  - `WorkspaceController`: entry redirect (`/` → `dashboard`/`login`) dan agregasi query Dashboard dinamis.
  - `CategoryController`, `UnitController`, `CostComponentController`, `ProductController`: CRUD 4 Master Data, pencarian, filter, pagination, dan proteksi relasi hapus.
  - `CalculationController`: validasi input perhitungan & tipe komponen, kalkulasi presisi menggunakan PHP `bcmath` (`HALF_UP`), transaksi atomik `DB::transaction`, Detail dari record DB, Edit/Hitung Ulang record yang sama, dan Hapus tanpa menghapus Master Produk.
  - `ReportController`: daftar laporan, validasi seleksi lintas halaman / Pilih Semua, ekspor PDF (`barryvdh/laravel-dompdf`), dan ekspor Excel (`maatwebsite/excel` melalui `App\Exports\CalculationReportExport`).
- **View (`resources/views/`):** Blade layouts (`layouts/app.blade.php` Financial Workspace tanpa sidebar, `layouts/guest.blade.php` Login navy beranimasi CSS + `prefers-reduced-motion`), partials (`navbar-desktop`, `navbar-mobile`, `master-bottom-sheet`, `flash-messages`), reusable components (`page-header`, `empty-state`, `confirm-modal`), serta views per modul (`auth/`, `workspace/`, `master/`, `calculations/`, `reports/`).
- **Frontend Assets:** Bootstrap 5.3 + `resources/css/tihani.css` + Vanilla JS (`resources/js/app.js`: toggle password, reusable confirm modal, dynamic cost rows + live preview parity, dan persistent cross-page report selection), dibundel via Vite 7.

## 2. Alur Request & Penyimpanan Perhitungan

1. Admin mengakses `/perhitungan/create` (`middleware: auth`).
2. `CalculationController@create` memuat daftar produk yang belum memiliki perhitungan (`Product::whereDoesntHave('calculation')`) serta komponen biaya pengadaan & operasional dari MySQL.
3. Admin mengisi parameter; `resources/js/app.js` menampilkan live preview sementara tanpa menyimpan data.
4. Saat `POST /perhitungan`, `CalculationController@store` memvalidasi referensi produk/komponen/tipe/rentang angka, mengabaikan total dan nominal pajak kiriman client, menghitung ulang seluruh nilai HPP, keuntungan, Harga Jual Dasar, serta simulasi estimasi PPN (`DPP Nilai Lain = 11/12 × Harga Jual Dasar`, `Estimasi PPN = 12% × DPP penuh`, `Harga Jual Simulasi`) menggunakan PHP `bcmath`, lalu menyimpannya secara atomik dalam `DB::transaction` ke `calculations`, `calculation_details`, dan `calculation_taxes` (dilindungi `UNIQUE calculations.product_id`).
5. Saat `PUT /perhitungan/{calculation}`, `CalculationController@update` mengunci `product_id` yang sama, menghitung ulang seluruh nilai termasuk simulasi PPN di backend, memperbarui record `calculations` yang sama, mengganti `calculation_details`, dan menyinkronkan satu record `calculation_taxes` secara atomik tanpa membuat versi/duplikasi baru.

## 3. Route Inventory Lengkap (39 Routes)

| Method | URI | Named Route | Middleware | Action |
| --- | --- | --- | --- | --- |
| `GET` | `/` | `home` | `web` | `WorkspaceController@entry` |
| `GET` | `/login` | `login` | `web, guest` | `AuthController@showLoginForm` |
| `POST` | `/login` | `login.store` | `web, guest` | `AuthController@login` |
| `POST` | `/logout` | `logout` | `web, auth` | `AuthController@logout` |
| `GET` | `/dashboard` | `dashboard` | `web, auth` | `WorkspaceController@dashboard` |
| `GET` | `/perhitungan` | `calculations.index` | `web, auth` | `CalculationController@index` |
| `GET` | `/perhitungan/create` | `calculations.create` | `web, auth` | `CalculationController@create` |
| `POST` | `/perhitungan` | `calculations.store` | `web, auth` | `CalculationController@store` |
| `GET` | `/perhitungan/{calculation}` | `calculations.show` | `web, auth` | `CalculationController@show` |
| `GET` | `/perhitungan/{calculation}/edit` | `calculations.edit` | `web, auth` | `CalculationController@edit` |
| `PUT/PATCH` | `/perhitungan/{calculation}` | `calculations.update` | `web, auth` | `CalculationController@update` |
| `DELETE` | `/perhitungan/{calculation}` | `calculations.destroy` | `web, auth` | `CalculationController@destroy` |
| `GET` | `/laporan` | `reports.index` | `web, auth` | `ReportController@index` |
| `POST` | `/laporan/export/pdf` | `reports.export.pdf` | `web, auth` | `ReportController@exportPdf` |
| `POST` | `/laporan/export/excel` | `reports.export.excel` | `web, auth` | `ReportController@exportExcel` |
| `RESOURCE` | `/master/produk` *(6 routes)* | `master.products.*` | `web, auth` | `ProductController` (`except: show`) |
| `RESOURCE` | `/master/kategori` *(6 routes)* | `master.categories.*` | `web, auth` | `CategoryController` (`except: show`) |
| `RESOURCE` | `/master/satuan` *(6 routes)* | `master.units.*` | `web, auth` | `UnitController` (`except: show`) |
| `RESOURCE` | `/master/komponen-biaya` *(6 routes)* | `master.cost-components.*` | `web, auth` | `CostComponentController` (`except: show`) |

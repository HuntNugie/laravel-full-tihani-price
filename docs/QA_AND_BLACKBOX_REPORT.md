# Quality Assurance, Black Box Testing & Traceability Report (TIHANI PRICE)

## 1. Ringkasan Automated Regression Suite

- **Command:** `php artisan test`
- **Database Testing:** MySQL `8.4.13` terisolasi (`tihani_db_test`)
- **Hasil Aktual:** **74 passed, 0 failed (856 assertions)**
  - `AuthenticationTest` (10 tests): provisioning email, validasi duplikat/format, login valid/gagal/kosong, session regeneration, rate limiting, logout/invalidation, proteksi route guest/auth, CSRF, absennya `/register`, `/users`, `/staff`, `/settings`.
  - `DatabaseFoundationTest` (10 tests): isolasi `tihani_db_test`, 8 tabel inti & absennya `operational_costs`, pemisahan kolom `products`, tipe `DECIMAL` tanpa `FLOAT`/`DOUBLE`, relasi Eloquent, `UNIQUE product_id`, proteksi `RESTRICT` & `CASCADE`, seeder idempoten.
  - `FoundationShellTest` (4 tests): redirect entry, shell Financial Workspace desktop & mobile, 7 route navigasi utama HTTP 200.
  - `Master\CategoryCrudTest` (5), `UnitCrudTest` (5), `CostComponentCrudTest` (6), `ProductCrudTest` (7): CRUD lengkap, kode produk otomatis, pencarian, filter, pagination, validasi unique/referensi, proteksi hapus data berelasi, edit produk tidak mengubah hasil perhitungan.
  - `CalculationEngineTest` (5) & `CalculationWorkflowTest` (4): verifikasi Manual Test Fixture (HPP Rp600.000, Keuntungan Rp50.000, Harga Jual Dasar Rp650.000, DPP Rp595.833,33, Estimasi PPN Rp71.500, Harga Jual Simulasi Rp721.500), desimal & pembulatan HALF_UP, biaya nol/margin 0%, anti-tampering client, validasi tipe komponen, E2E create→list→detail→edit record sama→delete mempertahankan produk.
  - `TaxEstimationTest` (6 tests — M07): verifikasi lengkap Test 1–7 (`Rp650.000 → DPP Rp595.833,33 / PPN Rp71.500 / Simulasi Rp721.500`; `Rp100.000 → PPN Rp11.000 / Simulasi Rp111.000`; update atomik tanpa duplikasi `calculation_taxes`; validasi input negatif & anti-manipulasi pajak client; backfill historis `--dry-run` & idempoten tanpa mengubah HPP/laba/Harga Jual Dasar; konsistensi lintas Form/Daftar/Detail/Dashboard/Laporan/PDF/Excel serta kepatuhan disclaimer Non-PKP).
  - `DashboardTest` (2): skenario DB kosong, tambah produk, tambah perhitungan, hitung ulang, hapus perhitungan, dan tampilnya estimasi PPN simulasi.
  - `ReportExportTest` (3): proteksi auth, validasi kosong/ID invalid, verifikasi biner PDF (`%PDF-`) & parsing sel Excel (`.xlsx`) via `PhpSpreadsheet`, tipe numerik vs teks, formula injection neutralization, ekspor semua/sebagian/terfilter/pengecualian, serta perilaku fallback `Belum tersedia`.
  - `RegressionSecurityTest` (6): atomic rollback `DB::transaction`, seleksi lintas halaman pagination, penolakan ID terhapus saat ekspor, update Dashboard saat hapus produk, XSS escaping Blade, 404 bersih pada route model binding invalid.

## 2. Black Box Testing Matrix (Technical Walkthrough)

| Test Case ID | Modul | Skenario Pengujian | Expected Result | Actual Result | Status |
| --- | --- | --- | --- | --- | --- |
| `TC-01` | Auth | Login Admin dengan email & password valid | Redirect `/dashboard`, session diregenerasi | Redirect `/dashboard`, terautentikasi | **PASS** |
| `TC-02` | Auth | Login dengan password salah / kosong / >5 gagal | Ditolak di `/login`, rate limit aktif | Error tampil & throttle aktif | **PASS** |
| `TC-03` | Auth | Akses halaman internal tanpa login & cek `/register` | Redirect `/login`; `/register` 404 | Redirect `/login`; `/register` 404 | **PASS** |
| `TC-04` | Auth | Logout dari dropdown profil Admin | Sesi diinvalidasi, redirect `/login` | Redirect `/login`, akses `/dashboard` ditolak | **PASS** |
| `TC-05` | Master Kategori | Tambah, cari, pagination, edit, hapus bebas relasi | Tersimpan & terhapus di MySQL | Berfungsi penuh | **PASS** |
| `TC-06` | Master Kategori | Hapus kategori yang masih dipakai produk | Ditolak dengan pesan error, produk utuh | Ditolak via modal & server check | **PASS** |
| `TC-07` | Master Satuan | CRUD satuan + tolak duplikat & tolak hapus berelasi | Validasi & proteksi relasi bekerja | Berfungsi penuh | **PASS** |
| `TC-08` | Master Komponen | CRUD komponen (Pengadaan/Operasional), tolak tipe invalid & hapus berelasi | Hanya definisi jenis (tanpa nominal), proteksi bekerja | Berfungsi penuh | **PASS** |
| `TC-09` | Master Produk | Tambah produk mandiri tanpa perhitungan (kode opsional unik) | Tersimpan tanpa modal/kuantitas | Berfungsi penuh | **PASS** |
| `TC-10` | Master Produk | Hapus produk yang masih memiliki perhitungan aktif | Ditolak, produk & perhitungan tetap utuh | Ditolak dengan pesan error jelas | **PASS** |
| `TC-11` | Perhitungan | Tambah perhitungan dengan Manual Test Fixture (`Q=10, M=50.000, Pengadaan=60.000, Op=40.000, Margin=10%`) | Live preview & backend: Modal `Rp500.000`, HPP `Rp600.000`, HPP/unit `Rp60.000`, Keuntungan `Rp50.000`, Harga Jual Dasar `Rp650.000`, /unit `Rp65.000`, DPP `Rp595.833,33`, Estimasi PPN `Rp71.500`, Harga Jual Simulasi `Rp721.500` | Nilai identik 100% antara live preview, backend, Detail, Daftar, Dashboard, Laporan, PDF & Excel | **PASS** |
| `TC-12` | Perhitungan | Validasi kuantitas 0/negatif, biaya negatif, tipe komponen salah, manipulasi total & pajak client | Ditolak server; manipulasi client diabaikan | Terverifikasi pada `CalculationEngineTest` & `TaxEstimationTest` | **PASS** |
| `TC-13` | Perhitungan | Edit / Hitung Ulang (ubah parameter sehingga Harga Jual Dasar berubah) | Memperbarui record `calculations` & `calculation_taxes` yang sama secara atomik tanpa duplikasi | Record ID & tax ID sama diperbarui in-place | **PASS** |
| `TC-14` | Perhitungan | Hapus perhitungan aktif via modal konfirmasi | Perhitungan, detail & pajak terhapus; Master Produk tetap ada & bisa dipilih kembali | Master Produk utuh & muncul kembali di form Tambah | **PASS** |
| `TC-15` | Estimasi PPN | Simulasi otomatis PPN (`D07` Approved — PMK 131/2024): `Rp650.000 → Rp71.500`, `Rp100.000 → Rp11.000`, backfill historis, status Non-PKP | DPP `11/12`, tarif `12%` tanpa pembulatan prematur, tidak mengubah HPP/laba/Harga Jual Dasar, backfill idempoten, disclaimer Non-PKP tampil | Lulus seluruh skenario otomatis (`TaxEstimationTest`) & browser live | **PASS** |
| `TC-16` | Dashboard | DB kosong, tambah produk, tambah/edit/hapus perhitungan | Statistik & grafik berubah dinamis dari MySQL tanpa dummy | Terverifikasi otomatis & browser live | **PASS** |
| `TC-17` | Laporan | Seleksi baris, Pilih Semua, Batalkan Pilihan, lintas halaman | Counter akurat; seleksi lintas halaman konsisten | Berfungsi penuh (setelah perbaikan `BUG-03`) | **PASS** |
| `TC-18` | Laporan | Ekspor PDF (`Pilih Semua` & sebagian) | File `.pdf` A4 Landscape valid, logo SVG resmi, nominal konsisten | PDF valid 1.7, 1 halaman, visual terverifikasi | **PASS** |
| `TC-19` | Laporan | Ekspor Excel `.xlsx` (`Pilih Semua`, sebagian, filter, formula injection) | `.xlsx` valid, nilai uang/qty/margin bertipe numerik, kode teks, formula aman | Terverifikasi via `PhpSpreadsheet` | **PASS** |
| `TC-20` | Responsive UI | Uji 5 viewport (`1440x900`, `1280x800`, `768x1024`, `390x844`, `360x800`) | Zero horizontal overflow, bottom nav tidak menutupi konten, 0 console error | Semua 5 viewport lulus, 0 console/network error | **PASS** |
| `TC-21` | UAT | Uji penerimaan bersama Admin/Product Owner CV. Tihani Mafaza | Konfirmasi UAT oleh pengguna berwenang | Menunggu sesi UAT bersama Product Owner | **NOT RUN** |

## 3. Bug Report & Perbaikan Selama QA

| ID | Severity | Temuan | Penyebab | Perbaikan | Status |
| --- | --- | --- | --- | --- | --- |
| `BUG-01` | Medium | Tabel 11 kolom `/laporan` sedikit terpotong horizontal di desktop `1280x800`–`1440x900`. | Padding & lebar kolom terlalu lebar untuk kontainer `1200px`. | Menambahkan `.tp-ledger-table-report` dan menggabungkan tampilan kolom Pengadaan/Operasional secara rapi (`1152/1152px`, 0 clipping). | **FIXED & VERIFIED** |
| `BUG-02` | Low | Padding kanan `.form-select` sempat menimpa padding bawaan Bootstrap 5 & alignment header `Komponen Biaya` membungkus tombol. | Rule CSS `.form-control, .form-select` menyamakan `padding-right`. | Memisahkan `padding-right: 2.25rem` khusus `.form-select` dan `flex-md-row` pada `<x-page-header>`. | **FIXED & VERIFIED** |
| `BUG-03` | Medium | Stale ID di `sessionStorage` pada halaman `/laporan` menyebabkan counter sempat menampilkan jumlah lebih besar dari total data aktif setelah perhitungan dihapus. | `initReportSelection()` tidak menyaring ID tersimpan terhadap daftar ID aktif saat ini. | Mengirim `data-matching-ids` dari `ReportController@index` dan memangkas ID usang pada `loadState()` di `resources/js/app.js`. | **FIXED & VERIFIED** |

## 4. Requirement Traceability Matrix (Akhir)

| Req ID | Requirement | Implementasi | Test Case / Suite | Status |
| --- | --- | --- | --- | --- |
| `R01` | Login/logout Admin; tanpa register/user management | `AuthController`, `CreateAdminCommand`, `auth/login.blade.php` | `AuthenticationTest`, `TC-01`..`TC-04` | **PASS** |
| `R02` | CRUD 4 Master Data (Produk mandiri tanpa modal/kuantitas) | `Category/Unit/CostComponent/ProductController`, `master/*` | `Master\*CrudTest`, `TC-05`..`TC-10` | **PASS** |
| `R03` | Pilih produk & komponen biaya dari master pada form Perhitungan | `CalculationController`, `calculations/_form.blade.php` | `CalculationWorkflowTest`, `TC-11`..`TC-12` | **PASS** |
| `R04` | Rumus HPP, keuntungan dari total modal, harga jual dasar (backend otoritatif + live preview) | `CalculationController` (`bcmath`), `resources/js/app.js` | `CalculationEngineTest`, `TC-11`..`TC-12` | **PASS** |
| `R05` | Maksimal 1 perhitungan aktif per produk; Hitung Ulang update record sama | `UNIQUE calculations.product_id`, `CalculationController@update` | `DatabaseFoundationTest`, `CalculationWorkflowTest`, `TC-13` | **PASS** |
| `R06` | Detail perhitungan & hapus perhitungan mempertahankan Master Produk | `CalculationController@show/destroy`, FK `RESTRICT`/`CASCADE` | `DatabaseFoundationTest`, `CalculationWorkflowTest`, `TC-14` | **PASS** |
| `R07` | Simulasi estimasi PPN sesuai skenario tervalidasi (`D07`) | `config/tax.php`, `Calculation::calculateTaxSimulation`, `CalculationController`, `BackfillTaxEstimationCommand`, UI/Laporan/PDF/Excel | `TaxEstimationTest`, `CalculationEngineTest`, `TC-15`, `M07-01`..`M07-04` | **PASS** |
| `R08` | Dashboard Financial Workspace dinamis dari data aktual | `WorkspaceController@dashboard`, `workspace/dashboard.blade.php` | `DashboardTest`, `TC-16` | **PASS** |
| `R09` | Laporan & ekspor PDF/Excel seluruh atau data terpilih | `ReportController`, `CalculationReportExport`, `reports/*` | `ReportExportTest`, `RegressionSecurityTest`, `TC-17`..`TC-19` | **PASS** |
| `R10` | UI Financial Workspace desktop/mobile & identitas resmi TIHANI PRICE | `layouts/app`, `tihani.css`, `public/images/tihani-price-*.svg` | `FoundationShellTest`, `TC-20` (5 viewports) | **PASS** |
| `R11` | Security, data integrity, QA, instalasi ulang & dokumentasi | Security audit, `RegressionSecurityTest`, `README.md`, `docs/*` | `M10-01`..`M10-05`, `M11-01`..`M11-03` (UAT: `NOT RUN`) | **PASS (Teknis)** |

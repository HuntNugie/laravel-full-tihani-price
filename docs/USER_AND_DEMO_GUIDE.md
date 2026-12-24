# Panduan Pengguna Admin & Alur Demonstrasi (TIHANI PRICE)

## A. Panduan Singkat Pengguna (Admin CV. Tihani Mafaza)

1. **Login ke Aplikasi**
   - Buka alamat aplikasi di browser; sistem otomatis mengarahkan ke halaman `/login`.
   - Masukkan **Email** dan **Kata Sandi** Admin (dapat memeriksa ketikan dengan ikon mata), lalu klik tombol **Masuk**.
2. **Menyiapkan Master Data**
   - Pada desktop, klik menu **Master Data** di header atas; pada HP, ketuk tab **Master Data** di navigasi bawah untuk membuka bottom sheet.
   - Tambahkan terlebih dahulu:
     1. **Kategori Produk** (mis. *Perabot Kelas*, *Alat Tulis*, *Perlengkapan*).
     2. **Satuan Produk** (mis. *Unit*, *Pcs*, *Pack*, *Box*, *Set*, *Rim*).
     3. **Komponen Biaya** dengan memilih jenis **Biaya Pengadaan** (mis. *Ongkos Kirim*, *Packing*, *Parkir*) atau **Biaya Operasional** (mis. *Biaya Administrasi*, *Transportasi Operasional*).
     4. **Produk** dengan mengisi Nama Produk, lalu memilih Kategori dan Satuan dari master (Kode Produk digenerate otomatis oleh sistem dengan format `PRD-0001`, dst.).
3. **Membuat Perhitungan HPP & Harga Jual Dasar**
   - Buka menu **Perhitungan** lalu klik **+ Tambah Perhitungan**.
   - **Bagian A:** Pilih produk terdaftar yang belum memiliki perhitungan aktif (identitas otomatis tampil read-only).
   - **Bagian B:** Isi **Kuantitas** dan **Harga Modal per Unit (Rp)**.
   - **Bagian C & D:** Klik **+ Tambah Komponen Biaya** untuk menambahkan rincian biaya pengadaan dan/atau operasional beserta nominal dan keterangan.
   - **Bagian E:** Masukkan **Target Keuntungan (%)** — dihitung dari **Total Modal Pembelian**, bukan Total HPP.
   - Periksa **Bagian F (Ringkasan Hasil)** yang otomatis menampilkan **Harga Pokok Produksi**, **Estimasi Keuntungan**, **Harga Jual Dasar** (harga aktual perusahaan), serta kotak terpisah **Simulasi PPN (PMK 131/2024)** berisi **DPP Nilai Lain (11/12)**, **Estimasi PPN (12% × DPP)**, dan **Harga Jual Simulasi**, lalu klik **Simpan Perhitungan**.
4. **Melihat Detail, Hitung Ulang & Menghapus Perhitungan**
   - Klik **Detail** untuk meninjau rincian tersimpan.
   - Klik **Edit / Hitung Ulang** untuk memperbarui parameter perhitungan produk yang sama tanpa membuat duplikasi.
   - Klik **Hapus** dan konfirmasi pada dialog jika ingin menghapus perhitungan aktif (Master Produk tetap tersimpan dan dapat dihitung kembali).
5. **Membaca Dashboard Financial Workspace**
   - Menu **Dashboard** merangkum Akumulasi HPP, Total Keuntungan, progres jumlah produk yang sudah dihitung, Komposisi Biaya (Modal/Pengadaan/Operasional), HPP per Kategori, dan 5 Perhitungan Terbaru.
6. **Membuat Laporan & Ekspor PDF / Excel**
   - Buka menu **Laporan**, gunakan pencarian atau filter kategori bila diperlukan.
   - Centang satu/beberapa baris (tetap terjaga saat berpindah halaman) atau klik **Pilih Semua** untuk memilih seluruh data sesuai filter aktif.
   - Klik **Ekspor PDF** untuk dokumen cetak A4 Landscape atau **Ekspor Excel (.xlsx)** untuk file spreadsheet siap olah.
7. **Keluar (Logout)**
   - Klik lingkaran inisial profil Admin di pojok kanan atas, lalu pilih **Keluar**.

---

## B. Alur Demonstrasi Live (10 Langkah)

1. **Login** menggunakan akun Admin berbasis email (tunjukkan animasi navy, toggle show/hide password, dan validasi gagal/sukses).
2. **Master Data:** Tunjukkan dropdown desktop (dan bottom sheet mobile) serta contoh CRUD Kategori, Satuan, Komponen Biaya, dan Produk mandiri tanpa kolom modal.
3. **Tambah Perhitungan:** Pilih produk dari master, tunjukkan identitas otomatis read-only dan dynamic rows biaya.
4. **Live Preview:** Masukkan contoh hitung manual (`Q=10`, `Modal=Rp50.000`, `Pengadaan=Rp60.000`, `Operasional=Rp40.000`, `Keuntungan=10%`) dan tunjukkan preview `Harga Pokok Produksi Rp600.000`, `Estimasi Keuntungan Rp50.000`, `Harga Jual Dasar Rp650.000`, `DPP Nilai Lain Rp595.833,33`, `Estimasi PPN Rp71.500`, `Harga Jual Simulasi Rp721.500` beserta catatan Non-PKP.
5. **Simpan Hasil:** Simpan transaksi atomik dan tunjukkan halaman **Detail Perhitungan**.
6. **Hitung Ulang:** Ubah persentase keuntungan, simpan, dan tunjukkan record yang sama diperbarui tanpa duplikasi.
7. **Proteksi Integritas:** Tunjukkan produk dengan perhitungan aktif ditolak saat dicoba dihapus dari Master Produk.
8. **Dashboard Financial Workspace:** Tunjukkan Akumulasi HPP, progres produk, stacked bar Komposisi Biaya, HPP per Kategori, dan Perhitungan Terbaru pada desktop & mobile.
9. **Laporan & Pemilihan Data:** Tunjukkan filter kategori, checkbox satuan, dan Pilih Semua.
10. **Ekspor PDF & Excel:** Unduh dan buka file `.pdf` (A4 Landscape dengan logo resmi & disclaimer Non-PKP) serta `.xlsx` (nilai numerik dapat dijumlahkan dengan rumus Excel).

# Database Documentation — ERD & Data Dictionary (TIHANI PRICE)

## 1. Entity Relationship Diagram (Final Implementasi)

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK "NOT NULL (Admin login)"
        timestamp email_verified_at "nullable"
        varchar password
        varchar remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }

    categories {
        bigint id PK
        varchar name UK "120"
        text description "nullable"
        timestamp created_at
        timestamp updated_at
    }

    units {
        bigint id PK
        varchar name UK "60"
        varchar symbol "20, nullable"
        timestamp created_at
        timestamp updated_at
    }

    cost_components {
        bigint id PK
        varchar name UK "120"
        enum type "procurement | operational"
        text description "nullable"
        timestamp created_at
        timestamp updated_at
    }

    products {
        bigint id PK
        varchar code UK "50, nullable"
        varchar name "180, indexed"
        bigint category_id FK
        bigint unit_id FK
        timestamp created_at
        timestamp updated_at
    }

    calculations {
        bigint id PK
        bigint product_id FK, UK "1 : 0..1 active"
        decimal quantity "12,2"
        decimal unit_cost "15,2"
        decimal total_cost "15,2"
        decimal procurement_cost_total "15,2 default 0"
        decimal operational_cost_total "15,2 default 0"
        decimal total_hpp "15,2"
        decimal hpp_per_unit "15,2"
        decimal profit_margin_percent "7,4 default 0"
        decimal profit_amount "15,2 default 0"
        decimal base_selling_price "15,2"
        decimal base_selling_price_per_unit "15,2"
        enum tax_status "not_available|pending_validation|available|not_applicable"
        decimal tax_base_amount "15,2 nullable (DPP Nilai Lain)"
        decimal tax_estimation_amount "15,2 nullable (Estimasi PPN)"
        decimal simulated_selling_price "15,2 nullable (Harga Jual Simulasi)"
        decimal simulated_selling_price_per_unit "15,2 nullable (Simulasi / Unit)"
        text notes "nullable"
        timestamp created_at
        timestamp updated_at
    }

    calculation_details {
        bigint id PK
        bigint calculation_id FK
        bigint cost_component_id FK
        decimal amount "15,2"
        text notes "nullable"
        timestamp created_at
        timestamp updated_at
    }

    calculation_taxes {
        bigint id PK
        bigint calculation_id FK
        varchar tax_type "60 default PPN"
        varchar scenario "80 nullable (bkp_non_mewah_umum)"
        enum status "not_available|pending_validation|available|not_applicable"
        decimal tax_base_amount "15,2 nullable (DPP Nilai Lain)"
        tinyint dpp_factor_numerator "unsigned nullable (11)"
        tinyint dpp_factor_denominator "unsigned nullable (12)"
        decimal tax_rate "7,4 nullable (12.0000)"
        decimal tax_amount "15,2 nullable (Estimasi PPN)"
        decimal simulated_total_amount "15,2 nullable (Harga Jual Simulasi)"
        text parameter_notes "nullable"
        varchar regulation_reference "180 nullable"
        text simulation_disclaimer "nullable"
        timestamp created_at
        timestamp updated_at
    }

    categories ||--o{ products : "hasMany (ON DELETE RESTRICT)"
    units ||--o{ products : "hasMany (ON DELETE RESTRICT)"
    products ||--o| calculations : "hasOne 0..1 (UNIQUE, ON DELETE RESTRICT)"
    calculations ||--o{ calculation_details : "hasMany (ON DELETE CASCADE)"
    cost_components ||--o{ calculation_details : "hasMany (ON DELETE RESTRICT)"
    calculations ||--o{ calculation_taxes : "hasMany (ON DELETE CASCADE)"
```

## 2. Kamus Data Ringkas & Aturan Integritas

| Tabel | Primary Key | Constraint & Index Penting | Kebijakan Penghapusan (`ON DELETE`) |
| --- | --- | --- | --- |
| `users` | `id` | `UNIQUE (email)` | — |
| `categories` | `id` | `UNIQUE (name)` | Ditolak bila dirujuk `products` (`RESTRICT`) |
| `units` | `id` | `UNIQUE (name)` | Ditolak bila dirujuk `products` (`RESTRICT`) |
| `cost_components` | `id` | `UNIQUE (name)`, `INDEX (type)` | Ditolak bila dirujuk `calculation_details` (`RESTRICT`) |
| `products` | `id` | `UNIQUE (code)` (nullable), `INDEX (name)`, `FK (category_id)`, `FK (unit_id)` | Ditolak bila memiliki perhitungan aktif di `calculations` (`RESTRICT`) |
| `calculations` | `id` | `UNIQUE (product_id)`, `FK (product_id)`, `INDEX (tax_status)` | Menghapus `calculations` mempertahankan `products` dan men-cascade `calculation_details` & `calculation_taxes` |
| `calculation_details` | `id` | `FK (calculation_id)`, `FK (cost_component_id)`, `INDEX (calculation_id, cost_component_id)` | `CASCADE` dari `calculations`; `RESTRICT` dari `cost_components` |
| `calculation_taxes` | `id` | `FK (calculation_id)`, `INDEX (status)` | `CASCADE` dari `calculations` |

## 3. Ketentuan Presisi & Batasan Skema

1. **Nol penggunaan `FLOAT`/`DOUBLE`:** Seluruh nominal uang menggunakan `DECIMAL(15, 2)`, kuantitas `DECIMAL(12, 2)`, dan persentase/tarif `DECIMAL(7, 4)`.
2. **Master Produk mandiri:** Tabel `products` tidak memiliki kolom modal pembelian, kuantitas, biaya, HPP, keuntungan, harga jual, ataupun PPN.
3. **Tidak ada tabel `operational_costs`:** Sesuai Decision Gate `D05`, metode alokasi biaya periode tidak diimplementasikan; biaya operasional dimasukkan per produk melalui `calculation_details`.
4. **Simulasi Estimasi PPN (`M07` — `D07` Approved 24 Desember 2026):** Setiap perhitungan baru/diperbarui otomatis menyimpan `tax_status = 'available'`, `tax_base_amount` (DPP Nilai Lain = `Harga Jual Dasar × 11/12`), `tax_estimation_amount` (`DPP penuh × 12%` = `Harga Jual Dasar × 11%`), dan `simulated_selling_price` (`Harga Jual Dasar + Estimasi PPN`) pada `calculations`, serta jejak parameter lengkap pada satu baris `calculation_taxes` (skenario `bkp_non_mewah_umum`, faktor `11/12`, tarif `12%`, referensi `PMK No. 131 Tahun 2024 Pasal 3–4`, dan disclaimer Non-PKP). Record berstatus `not_available` atau `not_applicable` tetap didukung tanpa menampilkan nominal fiktif.

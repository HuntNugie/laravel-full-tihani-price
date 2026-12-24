<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Parameter Simulasi Estimasi PPN — TIHANI PRICE (Decision Gate D07)
    |--------------------------------------------------------------------------
    |
    | CV. Tihani Mafaza Bandung berstatus Non-PKP. Parameter berikut hanya
    | digunakan untuk simulasi informasi estimasi PPN berdasarkan Harga Jual
    | Dasar pada skema umum Barang Kena Pajak (BKP) non-mewah sesuai ketentuan
    | PMK No. 131 Tahun 2024 Pasal 3–4 (berlaku mulai 1 Januari 2025).
    |
    | Simulasi ini BUKAN pungutan PPN keluaran perusahaan, BUKAN penetapan
    | kewajiban pajak aktual, dan BUKAN dasar penerbitan Faktur Pajak.
    |
    */
    'ppn' => [
        'tax_type' => 'PPN',
        'scenario' => 'bkp_non_mewah_umum',
        'scenario_label' => 'Simulasi Umum BKP Non-Mewah (PMK 131/2024)',
        'dpp_factor_numerator' => 11,
        'dpp_factor_denominator' => 12,
        'rate_percent' => '12.0000',
        'effective_rate_percent' => '11.0000',
        'effective_date' => '2025-01-01',
        'regulation_reference' => 'PMK No. 131 Tahun 2024 Pasal 3–4 (berlaku 1 Januari 2025)',
        'parameter_notes' => 'Simulasi D07 disetujui 24 Desember 2026: DPP Nilai Lain = Harga Jual Dasar × 11/12; Estimasi PPN = DPP Nilai Lain × 12% (setara 11% dari Harga Jual Dasar tanpa pembulatan antara prematur).',
        'disclaimer' => 'Estimasi PPN merupakan simulasi berdasarkan skema umum BKP non-mewah dan bukan pungutan PPN perusahaan.',
    ],
];

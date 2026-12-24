<?php

namespace Database\Seeders;

use App\Models\Calculation;
use App\Models\Category;
use App\Models\CostComponent;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TihaniDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            // 1. Master Kategori Produk
            $categoriesData = [
                ['name' => 'Perabot Kelas', 'description' => 'Perlengkapan meja, kursi, lemari, dan papan tulis ruang kelas.'],
                ['name' => 'Alat Tulis', 'description' => 'Kertas, spidol, penghapus, dan perlengkapan tulis operasional sekolah.'],
                ['name' => 'Perlengkapan Sekolah', 'description' => 'Perlengkapan pendukung kegiatan belajar mengajar dan kebersihan ruang.'],
                ['name' => 'Elektronik', 'description' => 'Perangkat proyektor, pengeras suara, dan perlengkapan multimedia kelas.'],
                ['name' => 'Perlengkapan Kantor', 'description' => 'Kebutuhan administrasi ruang guru dan tata usaha sekolah.'],
            ];

            $categories = [];
            foreach ($categoriesData as $item) {
                $categories[$item['name']] = Category::query()->updateOrCreate(
                    ['name' => $item['name']],
                    ['description' => $item['description']]
                );
            }

            // 2. Master Satuan Produk
            $unitsData = [
                ['name' => 'Unit', 'symbol' => 'unit'],
                ['name' => 'Pcs', 'symbol' => 'pcs'],
                ['name' => 'Set', 'symbol' => 'set'],
                ['name' => 'Pack', 'symbol' => 'pack'],
                ['name' => 'Box', 'symbol' => 'box'],
                ['name' => 'Rim', 'symbol' => 'rim'],
            ];

            $units = [];
            foreach ($unitsData as $item) {
                $units[$item['name']] = Unit::query()->updateOrCreate(
                    ['name' => $item['name']],
                    ['symbol' => $item['symbol']]
                );
            }

            // 3. Master Komponen Biaya (Pengadaan & Operasional)
            $componentsData = [
                ['name' => 'Ongkos Kirim', 'type' => CostComponent::TYPE_PROCUREMENT, 'description' => 'Biaya pengiriman barang dari pemasok ke lokasi sekolah.'],
                ['name' => 'Packing & Kemasan', 'type' => CostComponent::TYPE_PROCUREMENT, 'description' => 'Biaya pengemasan kardus, pelindung, dan pengamanan barang.'],
                ['name' => 'Biaya Parkir & Bongkar Muat', 'type' => CostComponent::TYPE_PROCUREMENT, 'description' => 'Biaya parkir armada dan tenaga bongkar muat lapangan.'],
                ['name' => 'Biaya Instalasi & Perakitan', 'type' => CostComponent::TYPE_PROCUREMENT, 'description' => 'Biaya perakitan perabot atau pemasangan perangkat di ruang kelas.'],
                ['name' => 'Transportasi Operasional', 'type' => CostComponent::TYPE_OPERATIONAL, 'description' => 'Biaya perjalanan dan koordinasi pengiriman pengadaan.'],
                ['name' => 'Biaya Administrasi', 'type' => CostComponent::TYPE_OPERATIONAL, 'description' => 'Biaya pencetakan dokumen penawaran, berita acara, dan administrasi.'],
            ];

            $components = [];
            foreach ($componentsData as $item) {
                $components[$item['name']] = CostComponent::query()->updateOrCreate(
                    ['name' => $item['name']],
                    ['type' => $item['type'], 'description' => $item['description']]
                );
            }

            // 4. Master Produk (12 produk: 10 sudah dihitung, 2 belum dihitung)
            $productsData = [
                ['code' => 'PRD-0001', 'name' => 'Meja Siswa Kayu Jati', 'category' => 'Perabot Kelas', 'unit' => 'Unit'],
                ['code' => 'PRD-0002', 'name' => 'Kursi Siswa Rangka Besi', 'category' => 'Perabot Kelas', 'unit' => 'Unit'],
                ['code' => 'PRD-0003', 'name' => 'Papan Tulis Whiteboard 120x240', 'category' => 'Perabot Kelas', 'unit' => 'Unit'],
                ['code' => 'PRD-0004', 'name' => 'Kertas HVS A4 80gsm', 'category' => 'Alat Tulis', 'unit' => 'Rim'],
                ['code' => 'PRD-0005', 'name' => 'Spidol Whiteboard Hitam', 'category' => 'Alat Tulis', 'unit' => 'Box'],
                ['code' => 'PRD-0006', 'name' => 'Paket Perlengkapan Kebersihan Kelas', 'category' => 'Perlengkapan Sekolah', 'unit' => 'Set'],
                ['code' => 'PRD-0007', 'name' => 'Proyektor LCD Ruang Kelas', 'category' => 'Elektronik', 'unit' => 'Unit'],
                ['code' => 'PRD-0008', 'name' => 'Speaker Aktif Multimedia', 'category' => 'Elektronik', 'unit' => 'Set'],
                ['code' => 'PRD-0009', 'name' => 'Lemari Arsip Besi 2 Pintu', 'category' => 'Perlengkapan Kantor', 'unit' => 'Unit'],
                ['code' => 'PRD-0010', 'name' => 'Meja Guru Minimalis', 'category' => 'Perabot Kelas', 'unit' => 'Unit'],
                ['code' => 'PRD-0011', 'name' => 'Penghapus Whiteboard Magnetik', 'category' => 'Alat Tulis', 'unit' => 'Pcs'],
                ['code' => 'PRD-0012', 'name' => 'Rak Buku Perpustakaan 5 Susun', 'category' => 'Perlengkapan Sekolah', 'unit' => 'Unit'],
            ];

            $products = [];
            foreach ($productsData as $item) {
                $products[$item['code']] = Product::query()->updateOrCreate(
                    ['code' => $item['code']],
                    [
                        'name' => $item['name'],
                        'category_id' => $categories[$item['category']]->id,
                        'unit_id' => $units[$item['unit']]->id,
                    ]
                );
            }

            // 5. Perhitungan Aktif & Rincian Biaya untuk 10 Produk
            $calculationsData = [
                [
                    'code' => 'PRD-0001',
                    'quantity' => '20.00',
                    'unit_cost' => '450000.00',
                    'profit_margin_percent' => '15.0000',
                    'notes' => 'Pengadaan meubelair ruang kelas semester genap.',
                    'details' => [
                        ['component' => 'Ongkos Kirim', 'amount' => '650000.00', 'notes' => 'Armada truk engkel area Bandung'],
                        ['component' => 'Biaya Instalasi & Perakitan', 'amount' => '350000.00', 'notes' => 'Perakitan di lokasi sekolah'],
                        ['component' => 'Biaya Parkir & Bongkar Muat', 'amount' => '200000.00', 'notes' => 'Tenaga angkut 2 orang'],
                        ['component' => 'Transportasi Operasional', 'amount' => '250000.00', 'notes' => 'Koordinasi dan serah terima'],
                        ['component' => 'Biaya Administrasi', 'amount' => '150000.00', 'notes' => 'Dokumen BAST dan penawaran'],
                    ],
                ],
                [
                    'code' => 'PRD-0002',
                    'quantity' => '40.00',
                    'unit_cost' => '185000.00',
                    'profit_margin_percent' => '15.0000',
                    'notes' => 'Pengadaan kursi siswa rangka besi finishing powder coating.',
                    'details' => [
                        ['component' => 'Ongkos Kirim', 'amount' => '550000.00', 'notes' => 'Pengiriman langsung ke sekolah'],
                        ['component' => 'Packing & Kemasan', 'amount' => '300000.00', 'notes' => 'Pelindung busa dan kardus'],
                        ['component' => 'Transportasi Operasional', 'amount' => '200000.00', 'notes' => 'Monitoring pengiriman'],
                        ['component' => 'Biaya Administrasi', 'amount' => '150000.00', 'notes' => 'Administrasi pengadaan'],
                    ],
                ],
                [
                    'code' => 'PRD-0003',
                    'quantity' => '6.00',
                    'unit_cost' => '520000.00',
                    'profit_margin_percent' => '18.0000',
                    'notes' => 'Papan tulis dinding lengkap dengan bracket pemasangan.',
                    'details' => [
                        ['component' => 'Ongkos Kirim', 'amount' => '240000.00', 'notes' => 'Pengiriman pickup'],
                        ['component' => 'Biaya Instalasi & Perakitan', 'amount' => '240000.00', 'notes' => 'Pemasangan di 6 ruang kelas'],
                        ['component' => 'Transportasi Operasional', 'amount' => '120000.00', 'notes' => 'Survei ruang kelas'],
                        ['component' => 'Biaya Administrasi', 'amount' => '100000.00', 'notes' => 'Berita acara serah terima'],
                    ],
                ],
                [
                    'code' => 'PRD-0004',
                    'quantity' => '100.00',
                    'unit_cost' => '52000.00',
                    'profit_margin_percent' => '12.0000',
                    'notes' => 'Pengadaan kertas HVS A4 untuk ujian dan administrasi.',
                    'details' => [
                        ['component' => 'Ongkos Kirim', 'amount' => '175000.00', 'notes' => 'Pengiriman 20 dus'],
                        ['component' => 'Biaya Parkir & Bongkar Muat', 'amount' => '75000.00', 'notes' => 'Bongkar muat gudang sekolah'],
                        ['component' => 'Biaya Administrasi', 'amount' => '150000.00', 'notes' => 'Administrasi berkas pesanan'],
                    ],
                ],
                [
                    'code' => 'PRD-0005',
                    'quantity' => '30.00',
                    'unit_cost' => '82000.00',
                    'profit_margin_percent' => '15.0000',
                    'notes' => 'Isi 12 pcs per box, tinta isi ulang.',
                    'details' => [
                        ['component' => 'Ongkos Kirim', 'amount' => '75000.00', 'notes' => 'Kurir lokal Bandung'],
                        ['component' => 'Packing & Kemasan', 'amount' => '45000.00', 'notes' => 'Kardus pelindung'],
                        ['component' => 'Biaya Administrasi', 'amount' => '80000.00', 'notes' => 'Cetak dokumen pesanan'],
                    ],
                ],
                [
                    'code' => 'PRD-0006',
                    'quantity' => '15.00',
                    'unit_cost' => '140000.00',
                    'profit_margin_percent' => '15.0000',
                    'notes' => 'Sapu, pengki, tempat sampah tertutup, dan alat pel.',
                    'details' => [
                        ['component' => 'Ongkos Kirim', 'amount' => '185000.00', 'notes' => 'Pengiriman paket kebersihan'],
                        ['component' => 'Packing & Kemasan', 'amount' => '90000.00', 'notes' => 'Pengemasan per set kelas'],
                        ['component' => 'Transportasi Operasional', 'amount' => '125000.00', 'notes' => 'Pengantaran & pengecekan'],
                    ],
                ],
                [
                    'code' => 'PRD-0007',
                    'quantity' => '3.00',
                    'unit_cost' => '4800000.00',
                    'profit_margin_percent' => '10.0000',
                    'notes' => 'Proyektor XGA 3600 lumens garansi resmi distributor.',
                    'details' => [
                        ['component' => 'Ongkos Kirim', 'amount' => '150000.00', 'notes' => 'Pengiriman berasuransi'],
                        ['component' => 'Biaya Instalasi & Perakitan', 'amount' => '300000.00', 'notes' => 'Setting bracket dan uji fungsi'],
                        ['component' => 'Transportasi Operasional', 'amount' => '200000.00', 'notes' => 'Kunjungan teknisi & koordinasi'],
                        ['component' => 'Biaya Administrasi', 'amount' => '150000.00', 'notes' => 'Garansi dan dokumentasi serah terima'],
                    ],
                ],
                [
                    'code' => 'PRD-0008',
                    'quantity' => '4.00',
                    'unit_cost' => '950000.00',
                    'profit_margin_percent' => '12.0000',
                    'notes' => 'Speaker aktif ruang laboratorium bahasa dan aula.',
                    'details' => [
                        ['component' => 'Ongkos Kirim', 'amount' => '180000.00', 'notes' => 'Pengiriman perangkat audio'],
                        ['component' => 'Packing & Kemasan', 'amount' => '100000.00', 'notes' => 'Bubble wrap ganda'],
                        ['component' => 'Transportasi Operasional', 'amount' => '160000.00', 'notes' => 'Uji coba suara di lokasi'],
                    ],
                ],
                [
                    'code' => 'PRD-0009',
                    'quantity' => '4.00',
                    'unit_cost' => '1650000.00',
                    'profit_margin_percent' => '15.0000',
                    'notes' => 'Lemari arsip pelat baja untuk ruang tata usaha.',
                    'details' => [
                        ['component' => 'Ongkos Kirim', 'amount' => '420000.00', 'notes' => 'Pengiriman armada bak terbuka'],
                        ['component' => 'Biaya Parkir & Bongkar Muat', 'amount' => '220000.00', 'notes' => 'Penempatan ke ruang TU lantai 2'],
                        ['component' => 'Transportasi Operasional', 'amount' => '160000.00', 'notes' => 'Koordinasi lapangan'],
                        ['component' => 'Biaya Administrasi', 'amount' => '100000.00', 'notes' => 'Dokumen serah terima'],
                    ],
                ],
                [
                    'code' => 'PRD-0010',
                    'quantity' => '100.00',
                    'unit_cost' => '5000.00',
                    'profit_margin_percent' => '10.0000',
                    'notes' => null,
                    'details' => [
                        ['component' => 'Biaya Parkir & Bongkar Muat', 'amount' => '2000.00', 'notes' => null],
                        ['component' => 'Transportasi Operasional', 'amount' => '6000.00', 'notes' => null],
                    ],
                ],
            ];

            foreach ($calculationsData as $item) {
                $product = $products[$item['code']];
                $qty = $item['quantity'];
                $unitCost = $item['unit_cost'];
                $marginPct = $item['profit_margin_percent'];

                $totalCost = $this->bcRound(bcmul($qty, $unitCost, 8), 2);
                $procurementTotal = '0.00';
                $operationalTotal = '0.00';
                $detailPayloads = [];

                foreach ($item['details'] as $detail) {
                    $comp = $components[$detail['component']];
                    if ($comp->type === CostComponent::TYPE_PROCUREMENT) {
                        $procurementTotal = bcadd($procurementTotal, $detail['amount'], 2);
                    } else {
                        $operationalTotal = bcadd($operationalTotal, $detail['amount'], 2);
                    }

                    $detailPayloads[] = [
                        'cost_component_id' => $comp->id,
                        'amount' => $detail['amount'],
                        'notes' => $detail['notes'],
                    ];
                }

                $totalHpp = bcadd(bcadd($totalCost, $procurementTotal, 2), $operationalTotal, 2);
                $hppPerUnit = $this->bcRound(bcdiv($totalHpp, $qty, 8), 2);
                $profitAmount = $this->bcRound(bcmul($totalCost, bcdiv($marginPct, '100', 8), 8), 2);
                $baseSellingPrice = bcadd($totalHpp, $profitAmount, 2);
                $baseSellingPricePerUnit = $this->bcRound(bcdiv($baseSellingPrice, $qty, 8), 2);
                $taxSimulation = Calculation::calculateTaxSimulation($baseSellingPrice, $qty);

                $calculation = Calculation::query()->updateOrCreate(
                    ['product_id' => $product->id],
                    [
                        'quantity' => $qty,
                        'unit_cost' => $unitCost,
                        'total_cost' => $totalCost,
                        'procurement_cost_total' => $procurementTotal,
                        'operational_cost_total' => $operationalTotal,
                        'total_hpp' => $totalHpp,
                        'hpp_per_unit' => $hppPerUnit,
                        'profit_margin_percent' => $marginPct,
                        'profit_amount' => $profitAmount,
                        'base_selling_price' => $baseSellingPrice,
                        'base_selling_price_per_unit' => $baseSellingPricePerUnit,
                        'tax_status' => $taxSimulation['tax_status'],
                        'tax_base_amount' => $taxSimulation['tax_base_amount'],
                        'tax_estimation_amount' => $taxSimulation['tax_estimation_amount'],
                        'simulated_selling_price' => $taxSimulation['simulated_selling_price'],
                        'simulated_selling_price_per_unit' => $taxSimulation['simulated_selling_price_per_unit'],
                        'notes' => $item['notes'],
                    ]
                );

                $calculation->details()->delete();
                $calculation->details()->createMany($detailPayloads);
                $calculation->syncTaxSimulation($taxSimulation);
            }
        });
    }

    private function bcRound(string $number, int $precision = 2): string
    {
        if (! str_contains($number, '.')) {
            return bcadd($number, '0', $precision);
        }

        $increment = '0.'.str_repeat('0', $precision).'5';

        return bcadd($number, $increment, $precision);
    }
}

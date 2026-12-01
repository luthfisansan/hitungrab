<?php

namespace Tests\Unit;

use App\Services\RabCalculator;
use Tests\TestCase;

class RabCalculatorTest extends TestCase
{
    private RabCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new RabCalculator();
    }

    /**
     * Test 1: Harga satuan satu pekerjaan dihitung benar dari koefisien x harga komponen.
     * Dihitung manual di test dengan angka eksplisit.
     */
    public function test_harga_satuan_dihitung_benar_dengan_angka_eksplisit(): void
    {
        // Komponen buatan dengan angka eksplisit
        $komponen = [
            'semen'   => ['harga' => 1400],
            'pasir'   => ['harga' => 250000],
            'pekerja' => ['harga' => 130000],
        ];

        // Koefisien buatan:
        // semen: 10 kg x 1.400 = 14.000
        // pasir: 0.05 m3 x 250.000 = 12.500
        // pekerja: 0.2 OH x 130.000 = 26.000
        // Total manual = 14.000 + 12.500 + 26.000 = 52.500
        $koef = [
            'semen'   => 10,
            'pasir'   => 0.05,
            'pekerja' => 0.2,
        ];

        $hargaSatuan = $this->calculator->hitungHargaSatuan($koef, $komponen, 1.0);

        $this->assertEquals(52500.0, $hargaSatuan);
    }

    /**
     * Test 2: Faktor daerah mengalikan harga satuan dengan benar.
     */
    public function test_faktor_daerah_mengalikan_harga_satuan_dengan_benar(): void
    {
        $komponen = [
            'pekerja' => ['harga' => 130000],
            'mandor'  => ['harga' => 200000],
        ];

        // Koefisien pembersihan: 0.1 pekerja + 0.005 mandor
        // 0.1 * 130.000 = 13.000
        // 0.005 * 200.000 = 1.000
        // Total dasar = 14.000
        $koef = [
            'pekerja' => 0.1,
            'mandor'  => 0.005,
        ];

        // Acuan (1.0) => 14.000
        $hargaAcuan = $this->calculator->hitungHargaSatuan($koef, $komponen, 1.0);
        $this->assertEquals(14000.0, $hargaAcuan);

        // DKI Jakarta (1.05) => 14.000 * 1.05 = 14.700
        $hargaJakarta = $this->calculator->hitungHargaSatuan($koef, $komponen, 1.05);
        $this->assertEquals(14700.0, $hargaJakarta);

        // Jayapura (1.9) => 14.000 * 1.9 = 26.600
        $hargaJayapura = $this->calculator->hitungHargaSatuan($koef, $komponen, 1.9);
        $this->assertEquals(26600.0, $hargaJayapura);
    }

    /**
     * Test 3: Volume 0 atau kosong diabaikan.
     */
    public function test_volume_nol_atau_kosong_diabaikan(): void
    {
        $input = [
            'nama_proyek'     => 'Proyek Test',
            'daerah_id'       => 'bandung',
            'overhead_persen' => 10,
            'ppn_persen'      => 11,
            'volume'          => [
                'pembersihan'    => 0,
                'bouwplank'      => '0',
                'galian_pondasi' => '',
                'cat_dinding'    => -5,
            ],
        ];

        $hasil = $this->calculator->hitung($input);

        $this->assertEquals(0.0, $hasil['total_biaya_langsung']);
        $this->assertEquals(0.0, $hasil['grand_total']);
        $this->assertEmpty($hasil['divisi']);
    }

    /**
     * Test 4: Overhead, PPN, dan pembulatan ke ribuan terdekat benar.
     */
    public function test_overhead_ppn_dan_pembulatan_ke_ribuan_benar(): void
    {
        // Uji rumus hitung dengan data riil:
        // pembersihan volume 100 m2
        // Harga satuan pembersihan (bandung, faktor 1.0) = 14.000
        // Total biaya langsung = 100 * 14.000 = 1.400.000
        // Overhead (10%) = 140.000
        // Subtotal = 1.400.000 + 140.000 = 1.540.000
        // PPN (11%) = 11% * 1.540.000 = 169.400
        // Grand total murni = 1.540.000 + 169.400 = 1.709.400
        // Pembulatan ke ribuan terdekat: 1.709.400 => 1.709.000
        $input = [
            'nama_proyek'     => 'Uji Pembulatan',
            'daerah_id'       => 'bandung',
            'overhead_persen' => 10,
            'ppn_persen'      => 11,
            'volume'          => [
                'pembersihan' => 100,
            ],
        ];

        $hasil = $this->calculator->hitung($input);

        $this->assertEquals(1400000.0, $hasil['total_biaya_langsung']);
        $this->assertEquals(140000.0, $hasil['overhead_biaya']);
        $this->assertEquals(1540000.0, $hasil['subtotal']);
        $this->assertEquals(169400.0, $hasil['ppn_biaya']);
        $this->assertEquals(1709400.0, $hasil['grand_total_murni']);
        $this->assertEquals(1709000.0, $hasil['grand_total']);

        // Uji pembulatan ke atas (jika >= 500)
        // 1.250.500 dibulatkan ke ribuan terdekat => 1.251.000
        $this->assertEquals(1251000.0, round(1250500, -3));
        // 1.250.499 dibulatkan ke ribuan terdekat => 1.250.000
        $this->assertEquals(1250000.0, round(1250499, -3));
    }

    /**
     * Test 5: Fungsi terbilang benar untuk beberapa angka (0, 1.000, 125.000.000, 1.250.500).
     */
    public function test_fungsi_terbilang_benar(): void
    {
        $this->assertEquals('Nol rupiah', RabCalculator::terbilang(0));
        $this->assertEquals('Seribu rupiah', RabCalculator::terbilang(1000));
        $this->assertEquals('Seratus dua puluh lima juta rupiah', RabCalculator::terbilang(125000000));
        $this->assertEquals('Satu juta dua ratus lima puluh ribu lima ratus rupiah', RabCalculator::terbilang(1250500));
    }
}

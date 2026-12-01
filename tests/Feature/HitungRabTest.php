<?php

namespace Tests\Feature;

use App\Services\RabCalculator;
use Tests\TestCase;

class HitungRabTest extends TestCase
{
    /**
     * Test 1: Halaman form tampil (200).
     */
    public function test_form_tampil_dengan_status_200(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Estimasi Rencana Anggaran Biaya (RAB) Rumah Tinggal');
        $response->assertSee('Hitung RAB');
        $response->assertSee('Isi Contoh (Rumah Tipe 36)');
    }

    /**
     * Test 2: POST valid menampilkan grand total dan rincian.
     */
    public function test_post_valid_menampilkan_grand_total(): void
    {
        $payload = [
            'nama_proyek'     => 'Proyek Rumah Impian 2026',
            'daerah_id'       => 'bandung',
            'luas_bangunan'   => 36,
            'overhead_persen' => 10,
            'ppn_persen'      => 11,
            'volume'          => [
                'pembersihan' => 60,
                'bouwplank'   => 34,
            ],
        ];

        $response = $this->post('/hitung', $payload);

        $response->assertStatus(200);
        $response->assertSee('Proyek Rumah Impian 2026');
        $response->assertSee('Kota Bandung (acuan)');
        $response->assertSee('Grand Total Biaya (Dibulatkan)');
        $response->assertSee('Terbilang');
        $response->assertSessionHas('rab_hasil');
        $response->assertSessionHas('rab_input');

        // Pastikan angka terformat dalam format Rupiah
        $response->assertSee('Rp ');
    }

    /**
     * Test 3: POST dengan daerah tidak valid mengembalikan error validasi.
     */
    public function test_post_dengan_daerah_tidak_valid_mengembalikan_error_validasi(): void
    {
        $payload = [
            'nama_proyek'     => 'Proyek Daerah Palsu',
            'daerah_id'       => 'daerah_khayalan_123',
            'overhead_persen' => 10,
            'ppn_persen'      => 11,
            'volume'          => [
                'pembersihan' => 10,
            ],
        ];

        $response = $this->post('/hitung', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['daerah_id']);
    }

    /**
     * Test 4: POST dengan volume negatif mengembalikan error validasi.
     */
    public function test_post_dengan_volume_negatif_mengembalikan_error_validasi(): void
    {
        $payload = [
            'nama_proyek'     => 'Proyek Volume Negatif',
            'daerah_id'       => 'bandung',
            'overhead_persen' => 10,
            'ppn_persen'      => 11,
            'volume'          => [
                'pembersihan' => -15,
            ],
        ];

        $response = $this->post('/hitung', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['volume.pembersihan']);
    }

    /**
     * Test 5: Export CSV mengembalikan header text/csv.
     */
    public function test_export_csv_mengembalikan_header_text_csv(): void
    {
        // 1. Simulasikan perhitungan valid untuk mengisi session
        $payload = [
            'nama_proyek'     => 'Rumah Tipe 36 Sukamiskin',
            'daerah_id'       => 'bandung',
            'luas_bangunan'   => 36,
            'overhead_persen' => 10,
            'ppn_persen'      => 11,
            'volume'          => [
                'pembersihan' => 60,
                'bouwplank'   => 34,
            ],
        ];

        $calculator = app(RabCalculator::class);
        $hasil = $calculator->hitung($payload);

        $response = $this->withSession(['rab_hasil' => $hasil])
            ->get('/hasil/export-csv');

        $response->assertStatus(200);

        // Memastikan header content-type mengandung text/csv
        $contentType = $response->headers->get('content-type');
        $this->assertStringContainsString('text/csv', $contentType);

        // Memastikan isi CSV sesuai
        $content = $response->getContent();
        $this->assertStringContainsString('ESTIMASI RENCANA ANGGARAN BIAYA', $content);
        $this->assertStringContainsString('Rumah Tipe 36 Sukamiskin', $content);
        $this->assertStringContainsString('Grand Total', $content);
    }

    /**
     * Test 6: Export CSV tanpa session redirect ke halaman form.
     */
    public function test_export_csv_tanpa_session_redirect_ke_form(): void
    {
        $response = $this->get('/hasil/export-csv');

        $response->assertRedirect(route('rab.form'));
    }
}

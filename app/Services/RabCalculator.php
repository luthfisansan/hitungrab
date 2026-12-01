<?php

namespace App\Services;

class RabCalculator
{
    protected DataRepository $repository;

    public function __construct(?DataRepository $repository = null)
    {
        $this->repository = $repository ?? new DataRepository();
    }

    /**
     * Hitung harga satuan satu pekerjaan:
     * jumlah dari (koefisien x harga komponen) untuk semua komponen, dikali faktor daerah.
     * Tidak ada pembulatan di tengah proses.
     */
    public function hitungHargaSatuan(array $koef, array $komponen, float $faktorDaerah = 1.0): float
    {
        $totalDasar = 0.0;

        foreach ($koef as $komponenId => $koefisien) {
            $harga = 0.0;
            if (isset($komponen[$komponenId])) {
                $harga = is_array($komponen[$komponenId])
                    ? (float) ($komponen[$komponenId]['harga'] ?? 0)
                    : (float) $komponen[$komponenId];
            }

            $totalDasar += ((float) $koefisien) * $harga;
        }

        return $totalDasar * $faktorDaerah;
    }

    /**
     * Hitung harga satuan pekerjaan berdasarkan ID pekerjaan yang ada di AHSP
     */
    public function hitungHargaSatuanPekerjaan(string $pekerjaanId, float $faktorDaerah = 1.0): float
    {
        $pekerjaanList = $this->repository->getPekerjaanList();
        $komponenList = $this->repository->getKomponenList();

        if (!isset($pekerjaanList[$pekerjaanId])) {
            return 0.0;
        }

        $koef = $pekerjaanList[$pekerjaanId]['koef'] ?? [];
        return $this->hitungHargaSatuan($koef, $komponenList, $faktorDaerah);
    }

    /**
     * Menjalankan seluruh alur perhitungan RAB sesuai spesifikasi:
     * 1. Harga satuan = sum(koef x harga) x faktor daerah
     * 2. Jumlah harga item = volume x harga satuan pekerjaan
     * 3. Subtotal divisi = sum(jumlah harga item dalam divisi)
     * 4. Total biaya langsung = sum(subtotal divisi)
     * 5. Overhead & profit = persen x total biaya langsung
     * 6. Subtotal = biaya langsung + overhead & profit
     * 7. PPN = persen x subtotal
     * 8. Grand total = subtotal + PPN, dibulatkan ke ribuan terdekat
     * 9. Terbilang & biaya per m2
     */
    public function hitung(array $input): array
    {
        $daerahId = $input['daerah_id'] ?? $input['daerah'] ?? 'bandung';
        $daerahData = $this->repository->findDaerah($daerahId);
        $faktorDaerah = $daerahData ? (float) ($daerahData['faktor'] ?? 1.0) : 1.0;
        $namaDaerah = $daerahData ? ($daerahData['nama'] ?? $daerahId) : $daerahId;

        $namaProyek = !empty($input['nama_proyek']) ? trim((string) $input['nama_proyek']) : 'Rumah Tinggal';
        $luasBangunan = isset($input['luas_bangunan']) && $input['luas_bangunan'] !== '' && $input['luas_bangunan'] !== null
            ? (float) $input['luas_bangunan']
            : null;

        $overheadPersen = isset($input['overhead_persen']) ? (float) $input['overhead_persen'] : 10.0;
        $ppnPersen = isset($input['ppn_persen']) ? (float) $input['ppn_persen'] : 11.0;

        $divisiList = $this->repository->getDivisiList();
        $pekerjaanList = $this->repository->getPekerjaanList();
        $komponenList = $this->repository->getKomponenList();

        // Siapkan struktur divisi
        $divisiHasil = [];
        foreach ($divisiList as $div) {
            $divisiHasil[$div['id']] = [
                'id' => $div['id'],
                'nama' => $div['nama'],
                'items' => [],
                'subtotal' => 0.0,
            ];
        }

        $totalBiayaLangsung = 0.0;
        $itemCounter = 0;

        // Cek filter selected jika ada
        $selectedKeys = null;
        if (isset($input['selected'])) {
            $selectedKeys = is_array($input['selected']) ? $input['selected'] : [];
        }

        foreach ($pekerjaanList as $pekerjaanId => $pekerjaanInfo) {
            // Cek apakah ada seleksi eksplisit
            if ($selectedKeys !== null) {
                $isSelected = in_array($pekerjaanId, $selectedKeys, true) || isset($selectedKeys[$pekerjaanId]);
                if (!$isSelected) {
                    continue;
                }
            }

            // Ambil volume dari berbagai format input yang mungkin
            $volumeRaw = null;
            if (isset($input['volume'][$pekerjaanId])) {
                $volumeRaw = $input['volume'][$pekerjaanId];
            } elseif (isset($input['volumes'][$pekerjaanId])) {
                $volumeRaw = $input['volumes'][$pekerjaanId];
            } elseif (isset($input['pekerjaan'][$pekerjaanId]['volume'])) {
                $volumeRaw = $input['pekerjaan'][$pekerjaanId]['volume'];
            }

            if ($volumeRaw === null || $volumeRaw === '') {
                continue;
            }

            $volume = (float) $volumeRaw;

            // Aturan: Pekerjaan dengan volume 0 atau kosong diabaikan
            if ($volume <= 0.0) {
                continue;
            }

            // 1. Harga satuan pekerjaan = koef x komponen x faktor daerah
            $koef = $pekerjaanInfo['koef'] ?? [];
            $hargaSatuan = $this->hitungHargaSatuan($koef, $komponenList, $faktorDaerah);

            // 2. Jumlah harga item = volume x harga satuan
            $jumlahHarga = $volume * $hargaSatuan;

            $divId = $pekerjaanInfo['divisi_id'] ?? 'A';
            if (!isset($divisiHasil[$divId])) {
                $divisiHasil[$divId] = [
                    'id' => $divId,
                    'nama' => 'Divisi ' . $divId,
                    'items' => [],
                    'subtotal' => 0.0,
                ];
            }

            $itemCounter++;
            $itemData = [
                'no' => $itemCounter,
                'id' => $pekerjaanId,
                'nama' => $pekerjaanInfo['nama'] ?? $pekerjaanId,
                'volume' => $volume,
                'satuan' => $pekerjaanInfo['satuan'] ?? '',
                'harga_satuan' => $hargaSatuan,
                'jumlah_harga' => $jumlahHarga,
            ];

            $divisiHasil[$divId]['items'][] = $itemData;
            $divisiHasil[$divId]['subtotal'] += $jumlahHarga;
        }

        // 3 & 4. Hitung total biaya langsung dari subtotal setiap divisi
        // Hanya simpan divisi yang memiliki item pekerjaan
        $divisiAktif = [];
        foreach ($divisiHasil as $divId => $divData) {
            if (!empty($divData['items'])) {
                $totalBiayaLangsung += $divData['subtotal'];
                $divisiAktif[$divId] = $divData;
            }
        }

        // 5. Overhead & profit = persen x total biaya langsung
        $overheadBiaya = ($overheadPersen / 100.0) * $totalBiayaLangsung;

        // 6. Subtotal = biaya langsung + overhead & profit
        $subtotal = $totalBiayaLangsung + $overheadBiaya;

        // 7. PPN = persen x subtotal
        $ppnBiaya = ($ppnPersen / 100.0) * $subtotal;

        // 8. Grand total = subtotal + PPN, dibulatkan ke ribuan terdekat
        $grandTotalMurni = $subtotal + $ppnBiaya;
        $grandTotal = (float) round($grandTotalMurni, -3);

        // 9. Terbilang dan biaya per m2
        $terbilang = self::terbilang($grandTotal);
        $biayaPerM2 = ($luasBangunan !== null && $luasBangunan > 0)
            ? round($grandTotal / $luasBangunan, 0)
            : null;

        return [
            'nama_proyek'          => $namaProyek,
            'daerah'               => [
                'id'     => $daerahId,
                'nama'   => $namaDaerah,
                'faktor' => $faktorDaerah,
            ],
            'tanggal'              => now()->translatedFormat('d F Y'),
            'tanggal_iso'          => now()->format('Y-m-d'),
            'luas_bangunan'        => $luasBangunan,
            'overhead_persen'      => $overheadPersen,
            'overhead_biaya'       => $overheadBiaya,
            'ppn_persen'           => $ppnPersen,
            'ppn_biaya'            => $ppnBiaya,
            'divisi'               => $divisiAktif,
            'total_biaya_langsung' => $totalBiayaLangsung,
            'subtotal'             => $subtotal,
            'grand_total_murni'    => $grandTotalMurni,
            'grand_total'          => $grandTotal,
            'terbilang'            => $terbilang,
            'biaya_per_m2'         => $biayaPerM2,
            'raw_inputs'           => $input,
        ];
    }

    /**
     * Konversi angka ke kalimat bahasa Indonesia ("Terbilang")
     */
    public static function terbilang(float|int $angka): string
    {
        $angka = (int) round($angka);

        if ($angka === 0) {
            return 'Nol rupiah';
        }

        if ($angka < 0) {
            return 'Minus ' . lcfirst(self::terbilang(abs($angka)));
        }

        $kalimat = self::penyebut($angka);
        return ucfirst(trim($kalimat)) . ' rupiah';
    }

    /**
     * Rekursif penyebut kata angka dalam bahasa Indonesia
     */
    private static function penyebut(int $nilai): string
    {
        $bilangan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($nilai < 12) {
            return $bilangan[$nilai];
        }

        if ($nilai < 20) {
            return self::penyebut($nilai - 10) . ' belas';
        }

        if ($nilai < 100) {
            $sisa = $nilai % 10;
            return self::penyebut((int) ($nilai / 10)) . ' puluh' . ($sisa !== 0 ? ' ' . self::penyebut($sisa) : '');
        }

        if ($nilai < 200) {
            $sisa = $nilai - 100;
            return 'seratus' . ($sisa !== 0 ? ' ' . self::penyebut($sisa) : '');
        }

        if ($nilai < 1000) {
            $sisa = $nilai % 100;
            return self::penyebut((int) ($nilai / 100)) . ' ratus' . ($sisa !== 0 ? ' ' . self::penyebut($sisa) : '');
        }

        if ($nilai < 2000) {
            $sisa = $nilai - 1000;
            return 'seribu' . ($sisa !== 0 ? ' ' . self::penyebut($sisa) : '');
        }

        if ($nilai < 1000000) {
            $sisa = $nilai % 1000;
            return self::penyebut((int) ($nilai / 1000)) . ' ribu' . ($sisa !== 0 ? ' ' . self::penyebut($sisa) : '');
        }

        if ($nilai < 1000000000) {
            $sisa = $nilai % 1000000;
            return self::penyebut((int) ($nilai / 1000000)) . ' juta' . ($sisa !== 0 ? ' ' . self::penyebut($sisa) : '');
        }

        if ($nilai < 1000000000000) {
            $sisa = $nilai % 1000000000;
            return self::penyebut((int) ($nilai / 1000000000)) . ' miliar' . ($sisa !== 0 ? ' ' . self::penyebut($sisa) : '');
        }

        $sisa = $nilai % 1000000000000;
        return self::penyebut((int) ($nilai / 1000000000000)) . ' triliun' . ($sisa !== 0 ? ' ' . self::penyebut($sisa) : '');
    }

    /**
     * Format angka ke format mata uang Rupiah (contoh: "Rp 1.234.567")
     */
    public static function formatRupiah(float|int $angka): string
    {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

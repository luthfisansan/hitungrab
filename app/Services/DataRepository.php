<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class DataRepository
{
    /**
     * Pemetaan id pekerjaan ke id divisi (A - J)
     */
    public const PEKERJAAN_DIVISI = [
        'pembersihan'        => 'A',
        'bouwplank'          => 'A',
        'galian_pondasi'     => 'B',
        'urug_pasir_pondasi' => 'B',
        'pasangan_pondasi'   => 'B',
        'urug_pasir_lantai'  => 'B',
        'beton_k225'         => 'C',
        'pembesian'          => 'C',
        'bekisting'          => 'C',
        'dinding_bata'       => 'D',
        'plester'            => 'D',
        'acian'              => 'D',
        'lantai_keramik_40'  => 'E',
        'lantai_keramik_60'  => 'E',
        'rangka_atap'        => 'F',
        'atap_genteng_beton' => 'F',
        'atap_genteng_metal' => 'F',
        'atap_spandek'       => 'F',
        'plafon_gypsum'      => 'G',
        'pintu'              => 'H',
        'jendela'            => 'H',
        'titik_lampu'        => 'I',
        'titik_kontak'       => 'I',
        'panel_listrik'      => 'I',
        'sanitasi_km'        => 'I',
        'septic_tank'        => 'I',
        'cat_dinding'        => 'J',
        'cat_plafon'         => 'J',
    ];

    /**
     * Membaca dan meng-cache data komponen.json
     */
    public function getKomponenData(): array
    {
        return Cache::remember('master_komponen_data', 3600, function () {
            $path = resource_path('data/komponen.json');
            if (!File::exists($path)) {
                return [];
            }
            return json_decode(File::get($path), true) ?: [];
        });
    }

    /**
     * Mengambil daftar komponen bahan dan upah
     */
    public function getKomponenList(): array
    {
        $data = $this->getKomponenData();
        return $data['komponen'] ?? [];
    }

    /**
     * Membaca dan meng-cache data ahsp.json
     */
    public function getAhspData(): array
    {
        return Cache::remember('master_ahsp_data', 3600, function () {
            $path = resource_path('data/ahsp.json');
            if (!File::exists($path)) {
                return [];
            }
            return json_decode(File::get($path), true) ?: [];
        });
    }

    /**
     * Mengambil daftar divisi pekerjaan
     */
    public function getDivisiList(): array
    {
        $data = $this->getAhspData();
        return $data['divisi'] ?? [];
    }

    /**
     * Mengambil daftar pekerjaan beserta divisi dan id
     */
    public function getPekerjaanList(): array
    {
        $data = $this->getAhspData();
        $pekerjaan = $data['pekerjaan'] ?? [];

        foreach ($pekerjaan as $id => &$item) {
            $item['id'] = $id;
            $item['divisi_id'] = self::PEKERJAAN_DIVISI[$id] ?? 'A';
        }

        return $pekerjaan;
    }

    /**
     * Membaca dan meng-cache data daerah.json
     */
    public function getDaerahData(): array
    {
        return Cache::remember('master_daerah_data', 3600, function () {
            $path = resource_path('data/daerah.json');
            if (!File::exists($path)) {
                return [];
            }
            return json_decode(File::get($path), true) ?: [];
        });
    }

    /**
     * Mengambil daftar daerah beserta faktor kemahalan
     */
    public function getDaerahList(): array
    {
        $data = $this->getDaerahData();
        return $data['daerah'] ?? [];
    }

    /**
     * Mencari data daerah berdasarkan id
     */
    public function findDaerah(string $id): ?array
    {
        $list = $this->getDaerahList();
        foreach ($list as $daerah) {
            if ($daerah['id'] === $id) {
                return $daerah;
            }
        }
        return null;
    }

    /**
     * Mengambil pekerjaan yang sudah dikelompokkan berdasarkan divisi
     */
    public function getPekerjaanGroupedByDivisi(?string $daerahId = null): array
    {
        $divisiList = $this->getDivisiList();
        $pekerjaanList = $this->getPekerjaanList();
        $komponenList = $this->getKomponenList();

        $faktorDaerah = 1.0;
        if ($daerahId) {
            $daerah = $this->findDaerah($daerahId);
            if ($daerah && isset($daerah['faktor'])) {
                $faktorDaerah = (float) $daerah['faktor'];
            }
        }

        $grouped = [];
        foreach ($divisiList as $div) {
            $grouped[$div['id']] = [
                'id' => $div['id'],
                'nama' => $div['nama'],
                'pekerjaan' => [],
            ];
        }

        foreach ($pekerjaanList as $id => $item) {
            $divId = $item['divisi_id'];
            if (!isset($grouped[$divId])) {
                $grouped[$divId] = [
                    'id' => $divId,
                    'nama' => 'Divisi ' . $divId,
                    'pekerjaan' => [],
                ];
            }

            // Hitung harga satuan dasar (acuan)
            $hargaDasar = 0.0;
            if (isset($item['koef']) && is_array($item['koef'])) {
                foreach ($item['koef'] as $kId => $koef) {
                    $hargaKomponen = $komponenList[$kId]['harga'] ?? 0;
                    $hargaDasar += ((float) $koef) * ((float) $hargaKomponen);
                }
            }

            $item['harga_satuan_dasar'] = $hargaDasar;
            $item['harga_satuan'] = $hargaDasar * $faktorDaerah;

            $grouped[$divId]['pekerjaan'][$id] = $item;
        }

        return $grouped;
    }
}

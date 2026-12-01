<?php

namespace App\Http\Controllers;

use App\Http\Requests\HitungRabRequest;
use App\Services\DataRepository;
use App\Services\RabCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RabController extends Controller
{
    /**
     * Menampilkan formulir kalkulator estimasi RAB
     */
    public function index(DataRepository $repository, Request $request): View
    {
        $daerahList = $repository->getDaerahList();
        $selectedDaerahId = $request->old('daerah_id', session('rab_input.daerah_id', 'bandung'));
        $pekerjaanGrouped = $repository->getPekerjaanGroupedByDivisi($selectedDaerahId);
        $previousInput = session('rab_input', []);

        return view('rab.form', compact('daerahList', 'pekerjaanGrouped', 'previousInput', 'selectedDaerahId'));
    }

    /**
     * Memproses perhitungan RAB dan menampilkan halaman hasil
     */
    public function hitung(HitungRabRequest $request, RabCalculator $calculator): View
    {
        $validated = $request->validated();
        $hasil = $calculator->hitung($validated);

        // Simpan hasil dan input ke session untuk export CSV dan fitur hitung ulang
        session([
            'rab_hasil' => $hasil,
            'rab_input' => $request->all(),
        ]);

        return view('rab.hasil', compact('hasil'));
    }

    /**
     * Mengunduh data hasil perhitungan terakhir dalam format CSV
     */
    public function exportCsv(): Response|RedirectResponse
    {
        $hasil = session('rab_hasil');

        if (!$hasil) {
            return redirect()->route('rab.form')->with('warning', 'Belum ada data perhitungan RAB untuk diunduh.');
        }

        $handle = fopen('php://temp', 'r+');

        // Tambahkan UTF-8 BOM agar terbaca sempurna di Excel
        fputs($handle, "\xEF\xBB\xBF");

        // Metadata Proyek
        fputcsv($handle, ['ESTIMASI RENCANA ANGGARAN BIAYA (RAB) RUMAH TINGGAL']);
        fputcsv($handle, ['Nama Proyek', $hasil['nama_proyek']]);
        fputcsv($handle, ['Daerah', $hasil['daerah']['nama'] . ' (Faktor: ' . $hasil['daerah']['faktor'] . ')']);
        fputcsv($handle, ['Tanggal Perhitungan', $hasil['tanggal']]);
        if (!empty($hasil['luas_bangunan'])) {
            fputcsv($handle, ['Luas Bangunan', $hasil['luas_bangunan'] . ' m²']);
        }
        fputcsv($handle, []);

        // Tabel Rincian Pekerjaan
        fputcsv($handle, ['No', 'Divisi', 'Uraian Pekerjaan', 'Volume', 'Satuan', 'Harga Satuan (Rp)', 'Jumlah Harga (Rp)']);

        $no = 1;
        foreach ($hasil['divisi'] as $div) {
            fputcsv($handle, ['', 'DIVISI ' . $div['id'], $div['nama'], '', '', '', '']);
            foreach ($div['items'] as $item) {
                fputcsv($handle, [
                    $no++,
                    $div['id'],
                    $item['nama'],
                    $item['volume'],
                    $item['satuan'],
                    $item['harga_satuan'],
                    $item['jumlah_harga'],
                ]);
            }
            fputcsv($handle, ['', '', 'Subtotal Divisi ' . $div['id'], '', '', '', $div['subtotal']]);
            fputcsv($handle, []);
        }

        // Tabel Rekapitulasi
        fputcsv($handle, ['REKAPITULASI BIAYA']);
        fputcsv($handle, ['Total Biaya Langsung', '', '', '', '', '', $hasil['total_biaya_langsung']]);
        fputcsv($handle, ['Overhead & Profit (' . $hasil['overhead_persen'] . '%)', '', '', '', '', '', $hasil['overhead_biaya']]);
        fputcsv($handle, ['Subtotal (Biaya Langsung + Overhead)', '', '', '', '', '', $hasil['subtotal']]);
        fputcsv($handle, ['PPN (' . $hasil['ppn_persen'] . '%)', '', '', '', '', '', $hasil['ppn_biaya']]);
        fputcsv($handle, ['Grand Total (Dibulatkan ke ribuan)', '', '', '', '', '', $hasil['grand_total']]);
        fputcsv($handle, ['Terbilang', $hasil['terbilang']]);
        if (!empty($hasil['biaya_per_m2'])) {
            fputcsv($handle, ['Biaya per m²', $hasil['biaya_per_m2']]);
        }

        rewind($handle);
        $csvContent = stream_get_contents($handle);
        fclose($handle);

        $slug = Str::slug($hasil['nama_proyek'] ?: 'rumah-tinggal');
        $filename = 'RAB-' . $slug . '-' . date('Ymd-His') . '.csv';

        return response($csvContent, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}

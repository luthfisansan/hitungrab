<?php

namespace App\Http\Requests;

use App\Services\DataRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HitungRabRequest extends FormRequest
{
    /**
     * Tentukan apakah user memiliki otorisasi untuk membuat request ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi request.
     */
    public function rules(DataRepository $repository): array
    {
        $daerahList = $repository->getDaerahList();
        $validDaerahIds = array_column($daerahList, 'id');

        return [
            'nama_proyek'     => ['nullable', 'string', 'max:255'],
            'daerah_id'       => ['required', 'string', Rule::in($validDaerahIds)],
            'luas_bangunan'   => ['nullable', 'numeric', 'min:0'],
            'overhead_persen' => ['required', 'numeric', 'between:0,25'],
            'ppn_persen'      => ['required', 'numeric', 'between:0,15'],
            'selected'        => ['nullable', 'array'],
            'selected.*'      => ['string'],
            'volume'          => ['nullable', 'array'],
            'volume.*'        => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Pesan error kustom dalam bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'daerah_id.required'        => 'Daerah lokasi proyek wajib dipilih.',
            'daerah_id.in'              => 'Daerah yang dipilih tidak valid atau tidak terdaftar.',
            'luas_bangunan.numeric'     => 'Luas bangunan harus berupa angka.',
            'luas_bangunan.min'         => 'Luas bangunan tidak boleh bernilai negatif (minimal 0 m²).',
            'overhead_persen.required'  => 'Persentase overhead & profit wajib diisi.',
            'overhead_persen.numeric'   => 'Persentase overhead & profit harus berupa angka.',
            'overhead_persen.between'   => 'Persentase overhead & profit harus berada dalam rentang 0% hingga 25%.',
            'ppn_persen.required'       => 'Persentase PPN wajib diisi.',
            'ppn_persen.numeric'        => 'Persentase PPN harus berupa angka.',
            'ppn_persen.between'        => 'Persentase PPN harus berada dalam rentang 0% hingga 15%.',
            'volume.array'              => 'Format volume tidak valid.',
            'volume.*.numeric'          => 'Volume pekerjaan harus berupa angka.',
            'volume.*.min'              => 'Volume pekerjaan tidak boleh bernilai negatif (minimal 0).',
        ];
    }

    /**
     * Nama atribut dalam bahasa Indonesia untuk pesan validasi.
     */
    public function attributes(): array
    {
        return [
            'nama_proyek'     => 'nama proyek',
            'daerah_id'       => 'daerah lokasi',
            'luas_bangunan'   => 'luas bangunan',
            'overhead_persen' => 'persentase overhead & profit',
            'ppn_persen'      => 'persentase PPN',
            'volume.*'        => 'volume pekerjaan',
        ];
    }
}

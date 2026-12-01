@extends('layouts.app')

@section('title', 'Hasil Estimasi RAB - ' . ($hasil['nama_proyek'] ?? 'Rumah Tinggal'))

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('rab.form') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium rounded-md text-zinc-700 bg-white border border-zinc-300 hover:bg-zinc-50 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
            <svg class="w-4 h-4 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Hitung ulang
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('rab.export-csv') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium rounded-md bg-white border border-zinc-300 text-zinc-800 hover:bg-zinc-50 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                <svg class="w-4 h-4 text-zinc-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Unduh CSV
            </a>

            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-md bg-teal-700 hover:bg-teal-800 text-white transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                <svg class="w-4 h-4 text-teal-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- Main Paper Sheet -->
    <div class="bg-white rounded-lg border border-zinc-200/90 p-6 sm:p-8 space-y-8 print-sheet">
        <!-- Ringkasan Proyek & Grand Total -->
        <div class="pb-6 border-b border-zinc-200 flex flex-col md:flex-row md:items-start justify-between gap-6">
            <div class="space-y-3">
                <div>
                    <p class="text-xs font-medium text-zinc-500">Rencana Anggaran Biaya (RAB)</p>
                    <h1 class="text-xl sm:text-2xl font-bold text-zinc-900 tracking-tight mt-0.5">
                        {{ $hasil['nama_proyek'] }}
                    </h1>
                </div>

                <dl class="grid grid-cols-2 gap-x-6 gap-y-2 text-xs">
                    <div>
                        <dt class="text-zinc-500">Daerah</dt>
                        <dd class="font-medium text-zinc-900">
                            {{ $hasil['daerah']['nama'] }}
                            <span class="text-zinc-500 font-mono">({{ number_format($hasil['daerah']['faktor'], 2, ',', '.') }}x)</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Tanggal</dt>
                        <dd class="font-medium text-zinc-900">{{ $hasil['tanggal'] }}</dd>
                    </div>
                    @if ($hasil['luas_bangunan'])
                        <div>
                            <dt class="text-zinc-500">Luas Bangunan</dt>
                            <dd class="font-medium font-mono tabular-nums text-zinc-900">{{ number_format($hasil['luas_bangunan'], 2, ',', '.') }} m²</dd>
                        </div>
                        <div>
                            <dt class="text-zinc-500">Biaya per m²</dt>
                            <dd class="font-semibold font-mono tabular-nums text-teal-800">Rp {{ number_format($hasil['biaya_per_m2'], 0, ',', '.') }} / m²</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <!-- Grand Total Box (Clean, Soft Tinted) -->
            <div class="bg-[#F4F7F6] border border-teal-900/15 rounded-lg p-5 md:min-w-[300px] md:text-right print:bg-zinc-50 print:border-zinc-300">
                <span class="text-xs font-medium text-zinc-600 block">
                    Grand Total Biaya (Dibulatkan)
                </span>
                <div class="text-2xl sm:text-3xl font-bold font-mono tabular-nums text-teal-900 mt-1 print:text-zinc-900">
                    Rp {{ number_format($hasil['grand_total'], 0, ',', '.') }}
                </div>
                <p class="mt-2 text-xs text-zinc-700 leading-relaxed">
                    <span class="font-medium text-zinc-500">Terbilang:</span>
                    <span class="italic">{{ $hasil['terbilang'] }}</span>
                </p>
            </div>
        </div>

        <!-- Tabel RAB per Divisi -->
        <div class="space-y-3 page-break">
            <h2 class="text-sm font-semibold text-zinc-900">
                Rincian Pekerjaan per Divisi
            </h2>

            @if (empty($hasil['divisi']))
                <div class="p-8 text-center text-zinc-500 text-sm border border-zinc-200 rounded-md">
                    Tidak ada pekerjaan dengan volume lebih dari 0 yang dipilih.
                </div>
            @else
                <div class="overflow-x-auto border border-zinc-200 rounded-md">
                    <table class="w-full text-left text-xs sm:text-sm border-collapse print-table">
                        <thead>
                            <tr class="bg-zinc-50 text-zinc-600 text-xs font-medium border-b border-zinc-200">
                                <th class="py-2.5 px-3 w-12 text-center">No</th>
                                <th class="py-2.5 px-3">Uraian Pekerjaan</th>
                                <th class="py-2.5 px-3 text-right w-24">Volume</th>
                                <th class="py-2.5 px-3 text-center w-20">Satuan</th>
                                <th class="py-2.5 px-3 text-right w-36">Harga Satuan</th>
                                <th class="py-2.5 px-3 text-right w-40">Jumlah Harga</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            @php $noGlobal = 1; @endphp
                            @foreach ($hasil['divisi'] as $divId => $div)
                                <!-- Header Divisi -->
                                <tr class="bg-zinc-100/70 font-semibold text-zinc-900 border-t border-zinc-200">
                                    <td class="py-2 px-3 text-center font-mono text-xs text-zinc-600">{{ $divId }}</td>
                                    <td colspan="5" class="py-2 px-3 text-xs font-semibold text-zinc-800">
                                        Divisi {{ $divId }} &ndash; {{ $div['nama'] }}
                                    </td>
                                </tr>

                                <!-- Item Pekerjaan -->
                                @foreach ($div['items'] as $item)
                                    <tr class="hover:bg-zinc-50/60 transition">
                                        <td class="py-2 px-3 text-center text-xs text-zinc-400 font-mono tabular-nums">{{ $noGlobal++ }}</td>
                                        <td class="py-2 px-3 text-zinc-800">{{ $item['nama'] }}</td>
                                        <td class="py-2 px-3 text-right font-mono tabular-nums text-zinc-700">{{ number_format($item['volume'], 2, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-center text-xs text-zinc-500">{{ $item['satuan'] }}</td>
                                        <td class="py-2 px-3 text-right font-mono tabular-nums text-zinc-700">Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }}</td>
                                        <td class="py-2 px-3 text-right font-mono tabular-nums font-medium text-zinc-900">Rp {{ number_format($item['jumlah_harga'], 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach

                                <!-- Subtotal Divisi -->
                                <tr class="bg-zinc-50/90 font-semibold text-zinc-900 border-t border-zinc-200">
                                    <td colspan="5" class="py-2 px-3 text-right text-xs text-zinc-600">
                                        Subtotal Divisi {{ $divId }}
                                    </td>
                                    <td class="py-2 px-3 text-right font-mono tabular-nums text-zinc-900">
                                        Rp {{ number_format($div['subtotal'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Tabel Rekapitulasi -->
        <div class="pt-4 page-break">
            <div class="max-w-lg ml-auto border border-zinc-200 rounded-md overflow-hidden">
                <div class="bg-zinc-50 px-4 py-2.5 border-b border-zinc-200 text-xs font-semibold text-zinc-800">
                    Rekapitulasi Biaya
                </div>
                <table class="w-full text-xs sm:text-sm">
                    <tbody class="divide-y divide-zinc-100">
                        <tr>
                            <td class="py-2.5 px-4 text-zinc-600">Total Biaya Langsung</td>
                            <td class="py-2.5 px-4 text-right font-mono tabular-nums font-medium text-zinc-900">
                                Rp {{ number_format($hasil['total_biaya_langsung'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 text-zinc-600">
                                Overhead &amp; Profit ({{ number_format($hasil['overhead_persen'], 1, ',', '.') }}%)
                            </td>
                            <td class="py-2.5 px-4 text-right font-mono tabular-nums text-zinc-700">
                                Rp {{ number_format($hasil['overhead_biaya'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr class="bg-zinc-50/70 font-medium">
                            <td class="py-2.5 px-4 text-zinc-800">Subtotal</td>
                            <td class="py-2.5 px-4 text-right font-mono tabular-nums text-zinc-900">
                                Rp {{ number_format($hasil['subtotal'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-4 text-zinc-600">
                                PPN ({{ number_format($hasil['ppn_persen'], 1, ',', '.') }}%)
                            </td>
                            <td class="py-2.5 px-4 text-right font-mono tabular-nums text-zinc-700">
                                Rp {{ number_format($hasil['ppn_biaya'], 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2 px-4 text-xs text-zinc-400">Total Sebelum Pembulatan</td>
                            <td class="py-2 px-4 text-right font-mono tabular-nums text-xs text-zinc-400">
                                Rp {{ number_format($hasil['grand_total_murni'], 2, ',', '.') }}
                            </td>
                        </tr>
                        <tr class="bg-[#F4F7F6] font-bold text-sm sm:text-base border-t border-zinc-200 print:bg-zinc-100">
                            <td class="py-3 px-4 text-zinc-900">Grand Total</td>
                            <td class="py-3 px-4 text-right font-mono tabular-nums text-teal-900 print:text-zinc-900">
                                Rp {{ number_format($hasil['grand_total'], 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Catatan Kecil -->
        <p class="text-xs text-zinc-500 text-center pt-4 border-t border-zinc-100">
            Harga dan koefisien pada aplikasi ini adalah data contoh untuk keperluan pembelajaran.
        </p>
    </div>
</div>
@endsection

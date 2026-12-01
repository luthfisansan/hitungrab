@extends('layouts.app')

@section('title', 'Estimasi RAB Rumah Tinggal')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-zinc-900 tracking-tight">
                Estimasi Rencana Anggaran Biaya (RAB) Rumah Tinggal
            </h1>
            <p class="mt-1 text-sm text-zinc-600">
                Pilih pekerjaan, masukkan volume, dan sesuaikan parameter wilayah untuk menghitung estimasi biaya.
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" id="btnIsiContoh" class="px-3.5 py-2 text-xs font-semibold rounded-lg bg-white border border-zinc-300 text-zinc-800 hover:bg-zinc-50 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                Isi Contoh (Rumah Tipe 36)
            </button>
            <button type="button" id="btnResetForm" class="px-3 py-2 text-xs font-medium rounded-lg text-zinc-600 hover:text-zinc-900 hover:bg-zinc-200/60 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                Kosongkan
            </button>
        </div>
    </div>

    <!-- Validation Errors -->
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 rounded-lg p-4 text-sm text-red-900" role="alert">
            <p class="font-semibold mb-1">Periksa kembali data yang dimasukkan:</p>
            <ul class="list-disc list-inside text-xs sm:text-sm text-red-800 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('warning'))
        <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 text-xs sm:text-sm text-amber-900">
            {{ session('warning') }}
        </div>
    @endif

    <form action="{{ route('rab.hitung') }}" method="POST" id="formRab" class="space-y-6">
        @csrf

        <!-- Parameter Proyek -->
        <section class="bg-white rounded-lg border border-zinc-200/90 p-5 sm:p-6">
            <h2 class="text-sm font-semibold text-zinc-900 mb-4 pb-2.5 border-b border-zinc-100">
                Parameter Proyek
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
                <!-- Nama Proyek -->
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="nama_proyek" class="block text-xs font-medium text-zinc-700 mb-1.5">
                        Nama Proyek <span class="text-zinc-400 font-normal">(opsional)</span>
                    </label>
                    <input type="text"
                           id="nama_proyek"
                           name="nama_proyek"
                           value="{{ old('nama_proyek', $previousInput['nama_proyek'] ?? 'Pembangunan Rumah Tinggal') }}"
                           placeholder="Contoh: Rumah Tinggal Tipe 36"
                           class="w-full px-3 py-2 text-sm bg-white border @error('nama_proyek') border-red-400 @else border-zinc-300 @enderror rounded-md focus:outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/15 transition">
                </div>

                <!-- Wilayah / Daerah -->
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="daerah_id" class="block text-xs font-medium text-zinc-700 mb-1.5">
                        Daerah Lokasi Proyek <span class="text-red-600">*</span>
                    </label>
                    <select id="daerah_id"
                            name="daerah_id"
                            class="w-full px-3 py-2 text-sm bg-white border @error('daerah_id') border-red-400 @else border-zinc-300 @enderror rounded-md focus:outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/15 transition cursor-pointer">
                        @foreach ($daerahList as $daerah)
                            @php
                                $selected = old('daerah_id', $previousInput['daerah_id'] ?? $selectedDaerahId) === $daerah['id'];
                            @endphp
                            <option value="{{ $daerah['id'] }}"
                                    data-faktor="{{ $daerah['faktor'] }}"
                                    {{ $selected ? 'selected' : '' }}>
                                {{ $daerah['nama'] }} (Faktor {{ number_format($daerah['faktor'], 2, ',', '.') }}x)
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Luas Bangunan -->
                <div class="lg:col-span-2">
                    <label for="luas_bangunan" class="block text-xs font-medium text-zinc-700 mb-1.5">
                        Luas Bangunan <span class="text-zinc-400 font-normal">(opsional)</span>
                    </label>
                    <div class="relative">
                        <input type="number"
                               step="0.01"
                               min="0"
                               id="luas_bangunan"
                               name="luas_bangunan"
                               value="{{ old('luas_bangunan', $previousInput['luas_bangunan'] ?? '') }}"
                               placeholder="36"
                               class="w-full pr-10 pl-3 py-2 text-sm bg-white border @error('luas_bangunan') border-red-400 @else border-zinc-300 @enderror rounded-md focus:outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/15 transition font-mono tabular-nums">
                        <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs text-zinc-500 pointer-events-none">m²</span>
                    </div>
                </div>

                <!-- Overhead & Profit -->
                <div class="lg:col-span-2">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="overhead_persen" class="block text-xs font-medium text-zinc-700">
                            Overhead &amp; Profit <span class="text-red-600">*</span>
                        </label>
                        <span class="text-[11px] text-zinc-500">0–25%</span>
                    </div>
                    <div class="relative">
                        <input type="number"
                               step="0.1"
                               min="0"
                               max="25"
                               id="overhead_persen"
                               name="overhead_persen"
                               value="{{ old('overhead_persen', $previousInput['overhead_persen'] ?? 10) }}"
                               class="w-full pr-8 pl-3 py-2 text-sm bg-white border @error('overhead_persen') border-red-400 @else border-zinc-300 @enderror rounded-md focus:outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/15 transition font-mono tabular-nums">
                        <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs text-zinc-500 pointer-events-none">%</span>
                    </div>
                </div>

                <!-- PPN -->
                <div class="lg:col-span-2">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="ppn_persen" class="block text-xs font-medium text-zinc-700">
                            PPN <span class="text-red-600">*</span>
                        </label>
                        <span class="text-[11px] text-zinc-500">0–15%</span>
                    </div>
                    <div class="relative">
                        <input type="number"
                               step="0.1"
                               min="0"
                               max="15"
                               id="ppn_persen"
                               name="ppn_persen"
                               value="{{ old('ppn_persen', $previousInput['ppn_persen'] ?? 11) }}"
                               class="w-full pr-8 pl-3 py-2 text-sm bg-white border @error('ppn_persen') border-red-400 @else border-zinc-300 @enderror rounded-md focus:outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/15 transition font-mono tabular-nums">
                        <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs text-zinc-500 pointer-events-none">%</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Daftar Pekerjaan -->
        <section class="bg-white rounded-lg border border-zinc-200/90 overflow-hidden">
            <div class="px-5 py-4 border-b border-zinc-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-zinc-900">
                        Daftar Pekerjaan (Divisi A–J)
                    </h2>
                    <p class="text-xs text-zinc-500 mt-0.5">
                        Pekerjaan dengan volume 0 atau kosong otomatis diabaikan.
                    </p>
                </div>

                <!-- Filter Divisi -->
                <div class="flex items-center gap-1 overflow-x-auto pb-1 sm:pb-0 text-xs">
                    <button type="button" class="tab-category-btn px-2.5 py-1 rounded-md bg-teal-700 text-white font-medium shrink-0 cursor-pointer transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700" data-filter="all">
                        Semua
                    </button>
                    @foreach ($pekerjaanGrouped as $divId => $divisi)
                        <button type="button" class="tab-category-btn px-2 py-1 rounded-md bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-medium shrink-0 cursor-pointer transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700" data-filter="{{ $divId }}" title="{{ $divisi['nama'] }}">
                            {{ $divId }}<span id="tab-count-{{ $divId }}" class="ml-1 text-[11px] opacity-70"></span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Column Headers (Desktop) -->
            <div class="hidden md:grid md:grid-cols-12 gap-4 px-5 py-2.5 bg-zinc-50/80 border-b border-zinc-200/80 text-xs font-medium text-zinc-600">
                <div class="col-span-6">Uraian Pekerjaan</div>
                <div class="col-span-2 text-right">Harga Satuan</div>
                <div class="col-span-2 text-right">Volume</div>
                <div class="col-span-2 text-right">Jumlah Harga</div>
            </div>

            <!-- Division Groups -->
            <div>
                @foreach ($pekerjaanGrouped as $divId => $divisi)
                    <div class="division-group-container" data-div="{{ $divId }}">
                        <!-- Division Header -->
                        <div class="px-5 py-2.5 bg-zinc-100/70 border-y border-zinc-200/70 flex items-center justify-between">
                            <span class="text-xs font-semibold text-zinc-800">
                                {{ $divId }}. {{ $divisi['nama'] }}
                            </span>
                            <span id="div-subtotal-{{ $divId }}" class="font-mono tabular-nums text-xs font-medium text-zinc-600">
                                Rp 0
                            </span>
                        </div>

                        <!-- Division Items -->
                        <div class="divide-y divide-zinc-100">
                            @foreach ($divisi['pekerjaan'] as $pId => $item)
                                @php
                                    $oldVal = old('volume.' . $pId, $previousInput['volume'][$pId] ?? '');
                                    $isPositive = ($oldVal !== '' && (float) $oldVal > 0);
                                    $oldSelected = old('selected.' . $pId, $previousInput['selected'][$pId] ?? ($isPositive ? $pId : null));
                                    $checked = !empty($oldSelected) || $isPositive;
                                @endphp
                                <div class="px-5 py-3 grid grid-cols-1 md:grid-cols-12 gap-2 md:gap-4 items-center hover:bg-zinc-50/60 transition job-row {{ $checked ? 'bg-teal-50/30' : '' }}" id="row-{{ $pId }}">
                                    <!-- Checkbox & Uraian -->
                                    <div class="md:col-span-6 flex items-start gap-3">
                                        <input type="checkbox"
                                               name="selected[{{ $pId }}]"
                                               value="{{ $pId }}"
                                               id="check-{{ $pId }}"
                                               {{ $checked ? 'checked' : '' }}
                                               class="mt-1 w-4 h-4 rounded border-zinc-300 text-teal-700 focus:ring-teal-700 cursor-pointer job-checkbox"
                                               data-job="{{ $pId }}">
                                        <div>
                                            <label for="check-{{ $pId }}" class="text-sm font-medium text-zinc-900 cursor-pointer">
                                                {{ $item['nama'] }}
                                            </label>
                                            <div class="text-xs text-zinc-500 md:hidden mt-0.5">
                                                Satuan: {{ $item['satuan'] }} &middot;
                                                <span class="font-mono item-price-display-mobile" data-base-price="{{ $item['harga_satuan_dasar'] }}">Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Harga Satuan (Desktop) -->
                                    <div class="hidden md:block md:col-span-2 text-right font-mono tabular-nums text-xs text-zinc-600">
                                        <span class="item-price-display" data-base-price="{{ $item['harga_satuan_dasar'] }}" id="price-{{ $pId }}">
                                            Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }}
                                        </span>
                                        <span class="text-zinc-400">/{{ $item['satuan'] }}</span>
                                    </div>

                                    <!-- Volume Input -->
                                    <div class="md:col-span-2 flex items-center justify-between md:justify-end gap-2">
                                        <span class="text-xs text-zinc-500 md:hidden">Volume:</span>
                                        <div class="relative w-32 md:w-full">
                                            <input type="number"
                                                   step="0.01"
                                                   min="0"
                                                   name="volume[{{ $pId }}]"
                                                   id="vol-{{ $pId }}"
                                                   value="{{ $oldVal }}"
                                                   placeholder="0"
                                                   aria-label="Volume {{ $item['nama'] }}"
                                                   class="w-full pr-11 pl-2.5 py-1.5 text-sm text-right font-mono tabular-nums bg-white border @error('volume.' . $pId) border-red-400 @else border-zinc-300 @enderror rounded-md focus:outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/15 transition job-volume"
                                                   data-job="{{ $pId }}"
                                                   data-div="{{ $divId }}">
                                            <span class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-xs text-zinc-500 pointer-events-none">
                                                {{ $item['satuan'] }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Jumlah Harga -->
                                    <div class="md:col-span-2 flex items-center justify-between md:justify-end text-right">
                                        <span class="text-xs text-zinc-500 md:hidden">Jumlah:</span>
                                        <span class="font-mono tabular-nums text-sm font-medium text-zinc-900 line-item-total" id="total-{{ $pId }}">
                                            Rp 0
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Sticky Bottom Summary & Submit Bar -->
        <div class="sticky bottom-4 z-20 bg-white border border-zinc-300 rounded-lg shadow-md px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs">
                <div>
                    <span class="text-zinc-500 block">Biaya Langsung (<span id="liveItemCounter">0 item</span>)</span>
                    <span id="liveBiayaLangsung" class="font-mono tabular-nums font-semibold text-zinc-900 text-sm">Rp 0</span>
                </div>
                <div class="hidden sm:block h-7 w-px bg-zinc-200"></div>
                <div class="hidden md:block">
                    <span class="text-zinc-500 block">Overhead (<span id="liveOverheadPct">10</span>%) + PPN (<span id="livePpnPct">11</span>%)</span>
                    <span id="liveTambahan" class="font-mono tabular-nums font-medium text-zinc-700 text-sm">Rp 0</span>
                </div>
                <div class="hidden md:block h-7 w-px bg-zinc-200"></div>
                <div>
                    <span class="text-zinc-500 block">Estimasi Grand Total</span>
                    <span id="liveGrandTotal" class="font-mono tabular-nums font-bold text-teal-800 text-base sm:text-lg">Rp 0</span>
                </div>
            </div>

            <button type="submit"
                    class="w-full sm:w-auto px-6 py-2.5 bg-teal-700 hover:bg-teal-800 text-white font-semibold text-sm rounded-md transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 shrink-0">
                Hitung RAB
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const daerahSelect = document.getElementById('daerah_id');
    const overheadInput = document.getElementById('overhead_persen');
    const ppnInput = document.getElementById('ppn_persen');
    const btnIsiContoh = document.getElementById('btnIsiContoh');
    const btnResetForm = document.getElementById('btnResetForm');
    const formRab = document.getElementById('formRab');

    const liveItemCounter = document.getElementById('liveItemCounter');
    const liveBiayaLangsung = document.getElementById('liveBiayaLangsung');
    const liveOverheadPct = document.getElementById('liveOverheadPct');
    const livePpnPct = document.getElementById('livePpnPct');
    const liveTambahan = document.getElementById('liveTambahan');
    const liveGrandTotal = document.getElementById('liveGrandTotal');

    const tabButtons = document.querySelectorAll('.tab-category-btn');
    const divisionGroups = document.querySelectorAll('.division-group-container');

    tabButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            tabButtons.forEach(b => {
                b.classList.remove('bg-teal-700', 'text-white');
                b.classList.add('bg-zinc-100', 'text-zinc-700', 'hover:bg-zinc-200');
            });
            this.classList.remove('bg-zinc-100', 'text-zinc-700', 'hover:bg-zinc-200');
            this.classList.add('bg-teal-700', 'text-white');

            const filter = this.getAttribute('data-filter');
            divisionGroups.forEach(function(group) {
                if (filter === 'all' || group.getAttribute('data-div') === filter) {
                    group.classList.remove('hidden');
                } else {
                    group.classList.add('hidden');
                }
            });
        });
    });

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function getActiveFaktor() {
        const selectedOption = daerahSelect.options[daerahSelect.selectedIndex];
        return parseFloat(selectedOption ? selectedOption.getAttribute('data-faktor') : 1.0) || 1.0;
    }

    function recalculateLiveTotals() {
        const faktor = getActiveFaktor();

        let totalBiayaLangsung = 0;
        let totalItemsActive = 0;
        const divCounts = {};
        const divSubtotals = {};

        divisionGroups.forEach(function(g) {
            const d = g.getAttribute('data-div');
            divCounts[d] = 0;
            divSubtotals[d] = 0;
        });

        document.querySelectorAll('.job-volume').forEach(function(volInput) {
            const jobId = volInput.getAttribute('data-job');
            const divId = volInput.getAttribute('data-div');
            const row = document.getElementById('row-' + jobId);
            const checkbox = document.getElementById('check-' + jobId);
            const priceEl = document.getElementById('price-' + jobId);
            const totalEl = document.getElementById('total-' + jobId);

            const basePrice = parseFloat(priceEl ? priceEl.getAttribute('data-base-price') : 0) || 0;
            const currentUnitPrice = basePrice * faktor;

            if (priceEl) priceEl.textContent = formatRupiah(currentUnitPrice);
            if (row) {
                const mobilePrice = row.querySelector('.item-price-display-mobile');
                if (mobilePrice) mobilePrice.textContent = formatRupiah(currentUnitPrice);
            }

            const vol = parseFloat(volInput.value) || 0;
            const isChecked = checkbox ? checkbox.checked : false;

            if (isChecked && vol > 0) {
                const lineTotal = vol * currentUnitPrice;
                totalBiayaLangsung += lineTotal;
                totalItemsActive++;
                divCounts[divId] = (divCounts[divId] || 0) + 1;
                divSubtotals[divId] = (divSubtotals[divId] || 0) + lineTotal;

                if (totalEl) totalEl.textContent = formatRupiah(lineTotal);
                if (row) row.classList.add('bg-teal-50/30');
            } else {
                if (totalEl) totalEl.textContent = 'Rp 0';
                if (row) row.classList.remove('bg-teal-50/30');
            }
        });

        for (const [dId, sub] of Object.entries(divSubtotals)) {
            const subInd = document.getElementById('div-subtotal-' + dId);
            const tabCount = document.getElementById('tab-count-' + dId);
            if (subInd) subInd.textContent = formatRupiah(sub);
            if (tabCount) {
                const cnt = divCounts[dId] || 0;
                tabCount.textContent = cnt > 0 ? `(${cnt})` : '';
            }
        }

        const overheadPct = parseFloat(overheadInput.value) || 0;
        const ppnPct = parseFloat(ppnInput.value) || 0;

        const overheadBiaya = (overheadPct / 100.0) * totalBiayaLangsung;
        const subtotal = totalBiayaLangsung + overheadBiaya;
        const ppnBiaya = (ppnPct / 100.0) * subtotal;
        const grandTotal = Math.round((subtotal + ppnBiaya) / 1000) * 1000;

        liveItemCounter.textContent = totalItemsActive + ' item';
        liveBiayaLangsung.textContent = formatRupiah(totalBiayaLangsung);
        liveOverheadPct.textContent = overheadPct;
        livePpnPct.textContent = ppnPct;
        liveTambahan.textContent = formatRupiah(overheadBiaya + ppnBiaya);
        liveGrandTotal.textContent = formatRupiah(grandTotal);
    }

    daerahSelect.addEventListener('change', recalculateLiveTotals);
    overheadInput.addEventListener('input', recalculateLiveTotals);
    ppnInput.addEventListener('input', recalculateLiveTotals);

    document.querySelectorAll('.job-volume').forEach(function(volInput) {
        volInput.addEventListener('input', function() {
            const jobId = this.getAttribute('data-job');
            const checkbox = document.getElementById('check-' + jobId);
            const val = parseFloat(this.value);
            if (checkbox && val > 0) checkbox.checked = true;
            recalculateLiveTotals();
        });
    });

    document.querySelectorAll('.job-checkbox').forEach(function(cb) {
        cb.addEventListener('change', function() {
            const jobId = this.getAttribute('data-job');
            const volInput = document.getElementById('vol-' + jobId);
            if (this.checked && volInput && (!volInput.value || parseFloat(volInput.value) <= 0)) {
                volInput.focus();
            }
            recalculateLiveTotals();
        });
    });

    btnResetForm.addEventListener('click', function() {
        if (confirm('Kosongkan semua isian formulir?')) {
            formRab.reset();
            document.querySelectorAll('.job-volume').forEach(el => el.value = '');
            document.querySelectorAll('.job-checkbox').forEach(el => el.checked = false);
            recalculateLiveTotals();
        }
    });

    const contohTipe36 = {
        nama_proyek: 'Pembangunan Rumah Tinggal Tipe 36',
        daerah_id: 'bandung',
        luas_bangunan: '36',
        overhead_persen: '10',
        ppn_persen: '11',
        volumes: {
            'pembersihan': '60',
            'bouwplank': '34',
            'galian_pondasi': '24',
            'urug_pasir_pondasi': '3.5',
            'pasangan_pondasi': '18',
            'urug_pasir_lantai': '3.6',
            'beton_k225': '4.8',
            'pembesian': '550',
            'bekisting': '38',
            'dinding_bata': '120',
            'plester': '240',
            'acian': '240',
            'lantai_keramik_40': '36',
            'rangka_atap': '48',
            'atap_genteng_metal': '48',
            'plafon_gypsum': '36',
            'pintu': '4',
            'jendela': '4',
            'titik_lampu': '8',
            'titik_kontak': '5',
            'panel_listrik': '1',
            'sanitasi_km': '1',
            'septic_tank': '1',
            'cat_dinding': '240',
            'cat_plafon': '36'
        }
    };

    btnIsiContoh.addEventListener('click', function() {
        document.getElementById('nama_proyek').value = contohTipe36.nama_proyek;
        document.getElementById('daerah_id').value = contohTipe36.daerah_id;
        document.getElementById('luas_bangunan').value = contohTipe36.luas_bangunan;
        document.getElementById('overhead_persen').value = contohTipe36.overhead_persen;
        document.getElementById('ppn_persen').value = contohTipe36.ppn_persen;

        document.querySelectorAll('.job-volume').forEach(el => el.value = '');
        document.querySelectorAll('.job-checkbox').forEach(el => el.checked = false);

        for (const [jobId, vol] of Object.entries(contohTipe36.volumes)) {
            const volInput = document.getElementById('vol-' + jobId);
            const cb = document.getElementById('check-' + jobId);
            if (volInput) volInput.value = vol;
            if (cb) cb.checked = true;
        }

        recalculateLiveTotals();
    });

    recalculateLiveTotals();
});
</script>
@endsection

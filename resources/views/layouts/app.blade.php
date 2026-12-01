<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Estimasi RAB Rumah Tinggal')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                color: #18181b !important;
                font-size: 9pt !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .page-break {
                page-break-inside: avoid;
            }
            .print-sheet {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
            .print-table th, .print-table td {
                border-color: #d4d4d8 !important;
                padding: 4px 6px !important;
            }
        }
    </style>
</head>
<body class="bg-[#F6F6F4] text-zinc-900 min-h-full flex flex-col font-sans antialiased selection:bg-teal-100 selection:text-teal-950">
    <header class="bg-white border-b border-zinc-200/80 no-print">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between">
            <a href="{{ route('rab.form') }}" class="flex items-center gap-2.5 text-zinc-900 hover:text-teal-800 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 rounded">
                <svg class="w-5 h-5 text-teal-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
                <span class="font-semibold text-sm tracking-tight">Estimasi RAB Rumah Tinggal</span>
            </a>

            <nav class="flex items-center gap-4 text-xs font-medium">
                <a href="{{ route('rab.form') }}" class="text-zinc-600 hover:text-zinc-900 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 rounded">
                    Kalkulator
                </a>
                @if (session('rab_hasil'))
                    <a href="{{ route('rab.export-csv') }}" class="text-teal-700 hover:text-teal-900 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 rounded">
                        Unduh CSV Terakhir
                    </a>
                @endif
            </nav>
        </div>
    </header>

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-8">
        @yield('content')
    </main>

    <footer class="border-t border-zinc-200/80 py-5 mt-12 no-print text-xs text-zinc-500">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>Kalkulator Estimasi RAB Pembangunan Rumah Tinggal</span>
            <span>Data acuan AHSP &amp; IKK Daerah</span>
        </div>
    </footer>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuitansi {{ $transaction->transaction_number }}</title>
    
    <!-- Google Fonts for premium looks -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Load Tailwind & app styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        
        /* Print optimization styling */
        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm 12mm;
            }
            .no-print {
                display: none !important;
            }
            body {
                background-color: white !important;
                color: black !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .print-container {
                border: none !important;
                box-shadow: none !important;
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .kuitansi-border {
                border: 2px solid #1e293b !important;
            }
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 min-h-screen py-10 px-4">

    <!-- Floating Action Buttons -->
    <div class="no-print max-w-4xl mx-auto mb-6 flex justify-between items-center bg-white p-4 border border-gray-100 shadow-sm rounded-2xl">
        <div class="flex items-center space-x-2">
            <i data-lucide="info" class="w-5 h-5 text-brand-primary"></i>
            <span class="text-sm font-medium text-gray-600">Tekan tombol cetak untuk mencetak atau menyimpan sebagai PDF.</span>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-md transition-all text-sm space-x-2">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak Kuitansi</span>
            </button>
            <button onclick="window.close()" class="inline-flex items-center px-4 py-2 border border-gray-200 text-gray-500 hover:bg-gray-50 font-bold rounded-xl transition-all text-sm space-x-2">
                <i data-lucide="x" class="w-4 h-4"></i>
                <span>Tutup</span>
            </button>
        </div>
    </div>

    <!-- Print Container Sheet -->
    <div class="print-container bg-white max-w-4xl mx-auto p-10 md:p-12 border border-gray-200 shadow-lg rounded-3xl relative overflow-hidden">
        
        <!-- Watermark background for authenticity (hidden during printing or kept subtle) -->
        <div class="absolute inset-0 flex items-center justify-center opacity-[0.02] pointer-events-none select-none">
            <i data-lucide="award" class="w-96 h-96"></i>
        </div>

        <!-- 1. KOP SURAT (Letterhead) -->
        <div class="flex items-center justify-between border-b-4 border-double border-gray-800 pb-3 mb-4">
            <div class="w-24 shrink-0 flex items-center justify-start">
                @if($profile->logo_path && Storage::disk('public')->exists($profile->logo_path))
                    <img src="{{ asset('storage/' . $profile->logo_path) }}" class="max-h-20 max-w-full object-contain" alt="Logo BUMDes">
                @else
                    <div class="w-16 h-16 bg-emerald-50 text-emerald-700 rounded-2xl flex items-center justify-center font-bold text-xl shadow-xs border border-emerald-100">
                        B
                    </div>
                @endif
            </div>
            <div class="text-center flex-1 px-4">
                <h2 class="text-xl md:text-2xl font-extrabold uppercase text-emerald-800 tracking-wide">{{ $profile->name ?? 'BUMDes Karya Mandiri Sejahtera' }}</h2>
                @if($profile->legal_number)
                    <h3 class="text-xs md:text-sm font-semibold text-gray-600">Badan Hukum No: {{ $profile->legal_number }}</h3>
                @endif
                <p class="text-[11px] md:text-xs text-gray-500 mt-1.5">Alamat: {{ $profile->address ?? 'Alamat belum diatur' }}</p>
                <p class="text-[11px] md:text-xs text-gray-500">Telp: {{ $profile->phone ?? '-' }} | Email: {{ $profile->email ?? '-' }}</p>
            </div>
            <div class="w-24 shrink-0 flex justify-end">
                <!-- Balanced placeholder -->
                @if($profile->logo_path && Storage::disk('public')->exists($profile->logo_path))
                    <div class="w-20"></div>
                @endif
            </div>
        </div>

        <!-- 2. JUDUL DOKUMEN -->
        <div class="text-center mb-4">
            <h1 class="text-xl md:text-2xl font-extrabold tracking-wider uppercase text-gray-800">
                {{ $transaction->type === 'income' ? 'Bukti Penerimaan Kas' : 'Bukti Pengeluaran Kas' }}
            </h1>
            <p class="text-sm font-medium text-gray-500 mt-1">
                No. Transaksi: <span class="font-semibold text-gray-700">{{ $transaction->transaction_number }}</span>
            </p>
        </div>

        <!-- 3. KUITANSI BODY -->
        <div class="kuitansi-border border-2 border-gray-200 rounded-2xl p-4 md:p-6 space-y-3 bg-gray-50/50">
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-start pb-3 border-b border-gray-100">
                <div class="md:col-span-1 text-sm font-bold text-gray-500 uppercase tracking-wider">
                    {{ $transaction->type === 'income' ? 'Diterima Dari' : 'Dibayarkan Kepada' }}
                </div>
                <div class="md:col-span-3 text-base font-bold text-gray-800">
                    : &nbsp; {{ $transaction->recipient_payer_name }}
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-start pb-3 border-b border-gray-100">
                <div class="md:col-span-1 text-sm font-bold text-gray-500 uppercase tracking-wider">
                    Uang Sejumlah
                </div>
                <div class="md:col-span-3 text-base font-bold italic text-emerald-800 bg-emerald-50/50 p-2.5 rounded-xl border border-emerald-100">
                    : &nbsp; * {{ $terbilangString }} *
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-start pb-3 border-b border-gray-100">
                <div class="md:col-span-1 text-sm font-bold text-gray-500 uppercase tracking-wider">
                    Untuk Pembayaran
                </div>
                <div class="md:col-span-3 text-base text-gray-700 font-medium">
                    : &nbsp; {{ $transaction->description }}
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-start pb-1">
                <div class="md:col-span-1 text-sm font-bold text-gray-500 uppercase tracking-wider">
                    Unit Usaha / Kategori
                </div>
                <div class="md:col-span-3 text-sm text-gray-600 font-semibold">
                    : &nbsp; {{ $transaction->businessUnit->name }} &nbsp;|&nbsp; Kategori: {{ $transaction->transactionCategory->name }}
                </div>
            </div>

            @if($transaction->note)
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-start pt-2 pb-2 border-t border-gray-100 border-dashed">
                    <div class="md:col-span-1 text-sm font-bold text-gray-500 uppercase tracking-wider">
                        Catatan Tambahan
                    </div>
                    <div class="md:col-span-3 text-sm text-gray-500 italic">
                        : &nbsp; {{ $transaction->note }}
                    </div>
                </div>
            @endif
        </div>

        <!-- 4. TOTAL NOMINAL BOX -->
        <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="px-6 py-4 bg-emerald-600 text-white rounded-2xl flex items-center space-x-3 shadow-md">
                <span class="text-sm font-bold uppercase tracking-wider">Jumlah :</span>
                <span class="text-xl md:text-2xl font-extrabold">Rp {{ number_format($transaction->amount, 2, ',', '.') }}</span>
            </div>
            
            <div class="text-sm text-gray-500 font-semibold">
                {{ $profile->report_location ?? 'Desa' }}, {{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d F Y') }}
            </div>
        </div>

        <!-- 5. TANDA TANGAN (Signatures Section) -->
        <div class="grid grid-cols-3 gap-6 md:gap-8 mt-6 md:mt-8 text-center text-sm">
            
            <!-- Column 1: Recipient / Payer -->
            <div class="flex flex-col justify-between h-36 border border-gray-100/50 rounded-2xl p-3 bg-gray-50/20">
                <div>
                    <p class="font-bold text-gray-700 uppercase tracking-wider text-[10px]">
                        {{ $transaction->type === 'income' ? 'Penyetor / Pembayar' : 'Penerima Uang' }}
                    </p>
                </div>
                <div class="h-16 flex items-center justify-center">
                    <!-- Blank area for physical signature -->
                    <span class="text-gray-300 text-xs italic font-medium no-print">Tanda Tangan Fisik</span>
                </div>
                <div>
                    <p class="font-bold underline text-gray-800 text-xs">{{ $transaction->recipient_payer_name }}</p>
                    <p class="text-[9px] text-gray-400">Pihak Terkait</p>
                </div>
            </div>

            <!-- Column 2: Treasurer (Bendahara) -->
            <div class="flex flex-col justify-between h-36 border border-gray-100/50 rounded-2xl p-3 bg-gray-50/20">
                <div>
                    <p class="font-bold text-gray-700 uppercase tracking-wider text-[10px]">Bendahara</p>
                </div>
                <div class="h-16 flex items-center justify-center relative">
                    @if($profile->signature_path && Storage::disk('public')->exists($profile->signature_path))
                        <img src="{{ asset('storage/' . $profile->signature_path) }}" class="max-h-12 object-contain mx-auto" alt="Tanda Tangan Bendahara">
                    @else
                        <span class="text-gray-300 text-xs italic font-medium no-print">Belum Ada TTD</span>
                    @endif
                </div>
                <div>
                    <p class="font-bold underline text-gray-800 text-xs">{{ $profile->treasurer_name ?? 'Bendahara BUMDes' }}</p>
                    <p class="text-[9px] text-gray-400">NIP: {{ $profile->treasurer_nip ?? '-' }}</p>
                </div>
            </div>

            <!-- Column 3: Director (Direktur) -->
            <div class="flex flex-col justify-between h-36 border border-gray-100/50 rounded-2xl p-3 bg-gray-50/20">
                <div>
                    <p class="font-bold text-gray-700 uppercase tracking-wider text-[10px]">Direktur Utama</p>
                </div>
                <div class="h-16 flex items-center justify-center">
                    <!-- Blank area for physical signature -->
                    <span class="text-gray-300 text-xs italic font-medium no-print">Tanda Tangan Fisik</span>
                </div>
                <div>
                    <p class="font-bold underline text-gray-800 text-xs">{{ $profile->director_name ?? 'Direktur BUMDes' }}</p>
                    <p class="text-[9px] text-gray-400">NIP: {{ $profile->director_nip ?? '-' }}</p>
                </div>
            </div>
            
        </div>
        
        <!-- Bottom verification details -->
        <div class="mt-6 pt-3 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between text-[10px] text-gray-400 font-medium">
            <div>
                Dicetak secara sistem oleh {{ Auth::user()->name }} pada {{ \Carbon\Carbon::now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB
            </div>
            <div class="mt-1 sm:mt-0 font-semibold text-emerald-800">
                Sistem Keuangan BUMDes Terverifikasi
            </div>
        </div>

    </div>

    <!-- Automatically trigger browser printing for convenience -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Initialize Lucide icons
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
</body>
</html>

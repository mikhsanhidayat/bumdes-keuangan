<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Daftar Transaksi Kas BUMDes</title>
    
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
                size: A4 landscape;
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
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 min-h-screen py-10 px-4">

    <!-- Floating Action Buttons -->
    <div class="no-print max-w-6xl mx-auto mb-6 flex justify-between items-center bg-white p-4 border border-gray-100 shadow-sm rounded-2xl">
        <div class="flex items-center space-x-2">
            <i data-lucide="info" class="w-5 h-5 text-brand-primary"></i>
            <span class="text-sm font-medium text-gray-600">Tekan tombol cetak untuk mencetak laporan atau menyimpan sebagai PDF.</span>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-md transition-all text-sm space-x-2">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak Laporan</span>
            </button>
            <button onclick="window.close()" class="inline-flex items-center px-4 py-2 border border-gray-200 text-gray-500 hover:bg-gray-50 font-bold rounded-xl transition-all text-sm space-x-2">
                <i data-lucide="x" class="w-4 h-4"></i>
                <span>Tutup</span>
            </button>
        </div>
    </div>

    <!-- Print Container Sheet (A4 Landscape optimized) -->
    <div class="print-container bg-white max-w-6xl mx-auto p-10 border border-gray-200 shadow-lg rounded-3xl relative overflow-hidden">
        
        <!-- Watermark background -->
        <div class="absolute inset-0 flex items-center justify-center opacity-[0.01] pointer-events-none select-none">
            <i data-lucide="award" class="w-[500px] h-[500px]"></i>
        </div>

        <!-- 1. KOP SURAT (Letterhead) -->
        <div class="flex items-center justify-between border-b-4 border-double border-gray-800 pb-3 mb-6">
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
                <h2 class="text-2xl font-extrabold uppercase text-emerald-800 tracking-wide">{{ $profile->name ?? 'BUMDes Karya Mandiri Sejahtera' }}</h2>
                @if($profile->legal_number)
                    <h3 class="text-sm font-semibold text-gray-600">Badan Hukum No: {{ $profile->legal_number }}</h3>
                @endif
                <p class="text-xs text-gray-500 mt-1.5">Alamat: {{ $profile->address ?? 'Alamat belum diatur' }}</p>
                <p class="text-xs text-gray-500">Telp: {{ $profile->phone ?? '-' }} | Email: {{ $profile->email ?? '-' }}</p>
            </div>
            <div class="w-24 shrink-0 flex justify-end">
                @if($profile->logo_path && Storage::disk('public')->exists($profile->logo_path))
                    <div class="w-20"></div>
                @endif
            </div>
        </div>

        <!-- 2. JUDUL DOKUMEN -->
        <div class="text-center mb-6">
            <h1 class="text-2xl font-extrabold tracking-wider uppercase text-gray-800">
                Laporan Daftar Transaksi Kas BUMDes
            </h1>
            <p class="text-xs font-semibold text-gray-500 mt-1">
                Dicetak berdasarkan filter pencarian yang diterapkan
            </p>
        </div>

        <!-- 3. INFORMASI FILTER LAPORAN -->
        <div class="bg-gray-50 border border-gray-100 rounded-2xl p-4 mb-6 grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
            <div>
                <span class="font-bold text-gray-500 uppercase block mb-1">Periode Tanggal</span>
                <span class="font-semibold text-gray-800">
                    @if($request->filled('start_date') && $request->filled('end_date'))
                        {{ \Carbon\Carbon::parse($request->start_date)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($request->end_date)->format('d/m/Y') }}
                    @else
                        Semua Periode
                    @endif
                </span>
            </div>
            <div>
                <span class="font-bold text-gray-500 uppercase block mb-1">Jenis Transaksi</span>
                <span class="font-semibold text-gray-800">
                    @if($request->type === 'income')
                        Hanya Pemasukan
                    @elseif($request->type === 'expense')
                        Hanya Pengeluaran
                    @else
                        Semua Jenis
                    @endif
                </span>
            </div>
            <div>
                <span class="font-bold text-gray-500 uppercase block mb-1">Unit Usaha</span>
                <span class="font-semibold text-gray-800">
                    @if($request->filled('business_unit_id'))
                        {{ \App\Models\BusinessUnit::find($request->business_unit_id)->name ?? 'Unit Tidak Ditemukan' }}
                    @else
                        Semua Unit Usaha
                    @endif
                </span>
            </div>
            <div>
                <span class="font-bold text-gray-500 uppercase block mb-1">Kategori</span>
                <span class="font-semibold text-gray-800">
                    @if($request->filled('category_id'))
                        {{ \App\Models\TransactionCategory::find($request->category_id)->name ?? 'Kategori Tidak Ditemukan' }}
                    @else
                        Semua Kategori
                    @endif
                </span>
            </div>
        </div>

        <!-- 4. TABEL TRANSAKSI -->
        <div class="overflow-x-auto border border-gray-200 rounded-2xl mb-6">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 font-bold border-b border-gray-200">
                        <th class="p-3 w-10 text-center">No</th>
                        <th class="p-3 w-40">Nomor & Tanggal</th>
                        <th class="p-3 w-44">Unit Usaha & Kategori</th>
                        <th class="p-3">Uraian / Pihak Terkait</th>
                        <th class="p-3 w-24 text-center">Status</th>
                        <th class="p-3 w-32 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-gray-700">
                    @forelse($transactions as $index => $trx)
                        <tr class="hover:bg-gray-50/50">
                            <td class="p-3 text-center text-gray-400 font-semibold">{{ $index + 1 }}</td>
                            <td class="p-3">
                                <div class="font-bold text-emerald-800">{{ $trx->transaction_number }}</div>
                                <div class="text-gray-400 text-[10px] mt-0.5">{{ \Carbon\Carbon::parse($trx->transaction_date)->format('d F Y') }}</div>
                            </td>
                            <td class="p-3">
                                <div class="font-semibold">{{ $trx->businessUnit->name }}</div>
                                <div class="text-gray-400 text-[10px] mt-0.5">Kat: {{ $trx->transactionCategory->name }}</div>
                            </td>
                            <td class="p-3">
                                <div class="font-medium text-gray-800">{{ $trx->description }}</div>
                                <div class="text-gray-400 text-[10px] mt-0.5 flex items-center">
                                    <i data-lucide="user" class="w-3 h-3 mr-1"></i>
                                    <span>Dari/Kepada: {{ $trx->recipient_payer_name }}</span>
                                </div>
                            </td>
                            <td class="p-3 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider
                                    {{ $trx->status === 'recorded' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $trx->status === 'recorded' ? 'Tercatat' : 'Batal' }}
                                </span>
                            </td>
                            <td class="p-3 text-right font-bold text-sm
                                {{ $trx->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $trx->type === 'income' ? '+' : '-' }}Rp{{ number_format($trx->amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-400 italic">
                                Tidak ada transaksi yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 5. RINGKASAN REKAPITULASI -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            <div class="bg-emerald-50/50 border border-emerald-100 rounded-2xl p-4 flex justify-between items-center">
                <div>
                    <span class="text-[10px] font-bold text-emerald-800 uppercase block tracking-wider">Total Pemasukan</span>
                    <span class="text-lg font-black text-emerald-950 mt-1 block">Rp{{ number_format($totalIncome, 0, ',', '.') }}</span>
                </div>
                <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-700">
                    <i data-lucide="trending-up" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="bg-rose-50/50 border border-rose-100 rounded-2xl p-4 flex justify-between items-center">
                <div>
                    <span class="text-[10px] font-bold text-rose-800 uppercase block tracking-wider">Total Pengeluaran</span>
                    <span class="text-lg font-black text-rose-950 mt-1 block">Rp{{ number_format($totalExpense, 0, ',', '.') }}</span>
                </div>
                <div class="w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-rose-700">
                    <i data-lucide="trending-down" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="border rounded-2xl p-4 flex justify-between items-center
                {{ $totalIncome - $totalExpense >= 0 ? 'bg-indigo-50/50 border-indigo-100' : 'bg-amber-50/50 border-amber-100' }}">
                <div>
                    <span class="text-[10px] font-bold uppercase block tracking-wider
                        {{ $totalIncome - $totalExpense >= 0 ? 'text-indigo-800' : 'text-amber-800' }}">
                        Selisih (Surplus/Defisit)
                    </span>
                    <span class="text-lg font-black mt-1 block
                        {{ $totalIncome - $totalExpense >= 0 ? 'text-indigo-950' : 'text-amber-950' }}">
                        Rp{{ number_format(abs($totalIncome - $totalExpense), 0, ',', '.') }}
                        <span class="text-xs font-bold font-sans">
                            ({{ $totalIncome - $totalExpense >= 0 ? 'Surplus' : 'Defisit' }})
                        </span>
                    </span>
                </div>
                <div class="w-10 h-10 rounded-full flex items-center justify-center
                    {{ $totalIncome - $totalExpense >= 0 ? 'bg-indigo-100 text-indigo-700' : 'bg-amber-100 text-amber-700' }}">
                    <i data-lucide="scale" class="w-5 h-5"></i>
                </div>
            </div>
        </div>

        <!-- 6. TANDA TANGAN (Signatures Section) -->
        <div class="grid grid-cols-3 gap-6 mt-8 text-center text-xs">
            <!-- Column 1: Prepared By -->
            <div class="flex flex-col justify-between h-32 border border-gray-100 rounded-2xl p-3 bg-gray-50/30">
                <div>
                    <p class="font-bold text-gray-700 uppercase tracking-wider text-[9px]">Pihak Terkait</p>
                </div>
                <div class="h-12 flex items-center justify-center">
                    <span class="text-gray-300 italic font-medium no-print text-[10px]">Tanda Tangan Fisik</span>
                </div>
                <div>
                    <p class="font-bold underline text-gray-800">-</p>
                    <p class="text-[8px] text-gray-400">Pihak Luar/Penerima</p>
                </div>
            </div>

            <!-- Column 2: Treasurer (Bendahara) -->
            <div class="flex flex-col justify-between h-32 border border-gray-100 rounded-2xl p-3 bg-gray-50/30">
                <div>
                    <p class="font-bold text-gray-700 uppercase tracking-wider text-[9px]">Bendahara</p>
                </div>
                <div class="h-12 flex items-center justify-center relative">
                    @if($profile->signature_path && Storage::disk('public')->exists($profile->signature_path))
                        <img src="{{ asset('storage/' . $profile->signature_path) }}" class="max-h-10 object-contain mx-auto" alt="Tanda Tangan Bendahara">
                    @else
                        <span class="text-gray-300 italic font-medium no-print text-[10px]">Belum Ada TTD</span>
                    @endif
                </div>
                <div>
                    <p class="font-bold underline text-gray-800">{{ $profile->treasurer_name ?? 'Bendahara BUMDes' }}</p>
                    <p class="text-[8px] text-gray-400">NIP: {{ $profile->treasurer_nip ?? '-' }}</p>
                </div>
            </div>

            <!-- Column 3: Director (Direktur) -->
            <div class="flex flex-col justify-between h-32 border border-gray-100 rounded-2xl p-3 bg-gray-50/30">
                <div>
                    <p class="font-bold text-gray-700 uppercase tracking-wider text-[9px]">Direktur Utama</p>
                </div>
                <div class="h-12 flex items-center justify-center">
                    <span class="text-gray-300 italic font-medium no-print text-[10px]">Tanda Tangan Fisik</span>
                </div>
                <div>
                    <p class="font-bold underline text-gray-800">{{ $profile->director_name ?? 'Direktur BUMDes' }}</p>
                    <p class="text-[8px] text-gray-400">NIP: {{ $profile->director_nip ?? '-' }}</p>
                </div>
            </div>
        </div>
        
        <!-- Bottom verification details -->
        <div class="mt-6 pt-3 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between text-[9px] text-gray-400 font-medium">
            <div>
                Dicetak secara sistem oleh {{ Auth::user()->name }} pada {{ \Carbon\Carbon::now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB
            </div>
            <div class="mt-1 sm:mt-0 font-semibold text-emerald-800">
                Laporan Keuangan BUMDes Resmi
            </div>
        </div>

    </div>

    <!-- Automatically trigger browser printing for convenience -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
</body>
</html>

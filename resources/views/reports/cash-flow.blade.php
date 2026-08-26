@extends('layouts.app', ['title' => 'Laporan Arus Kas BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Laporan Keuangan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Arus Kas</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Laporan Arus Kas</h1>
            <p class="text-sm text-brand-muted">Mutasi masuk dan keluar kas berdasarkan aktivitas operasional, investasi, dan pendanaan</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}"
                class="inline-flex items-center px-4 py-2 border border-gray-200 text-brand-muted hover:text-brand-danger hover:border-brand-danger bg-white font-semibold rounded-xl text-xs transition-colors shadow-xs">
                <i data-lucide="file-text" class="w-4 h-4 mr-2"></i>
                <span>Unduh PDF</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['format' => 'excel']) }}"
                class="inline-flex items-center px-4 py-2 border border-gray-200 text-brand-muted hover:text-emerald-600 hover:border-emerald-600 bg-white font-semibold rounded-xl text-xs transition-colors shadow-xs">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 mr-2"></i>
                <span>Unduh Excel</span>
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs">
        <form action="{{ route('reports.cash-flow') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
            <div>
                <label for="start_date" class="block text-xs font-semibold text-brand-text mb-1">Tanggal Mulai <span class="text-brand-danger">*</span></label>
                <input type="date" name="start_date" id="start_date" value="{{ $startDate }}" required
                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
            </div>
            <div>
                <label for="end_date" class="block text-xs font-semibold text-brand-text mb-1">Tanggal Selesai <span class="text-brand-danger">*</span></label>
                <input type="date" name="end_date" id="end_date" value="{{ $endDate }}" required
                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
            </div>
            <div>
                <label for="business_unit_id" class="block text-xs font-semibold text-brand-text mb-1">Unit Usaha BUMDes</label>
                <select name="business_unit_id" id="business_unit_id" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Unit Usaha</option>
                    @foreach ($businessUnits as $bu)
                        <option value="{{ $bu->id }}" {{ $businessUnitId == $bu->id ? 'selected' : '' }}>{{ $bu->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex space-x-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                    Tampilkan Laporan
                </button>
                <a href="{{ route('reports.cash-flow') }}" class="px-3 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors text-center flex items-center justify-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Summary Metrics Card -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-xs flex items-center space-x-4">
            <div class="p-3 bg-brand-light text-brand-primary rounded-xl">
                <i data-lucide="play" class="w-6 h-6"></i>
            </div>
            <div>
                <span class="block text-xs font-semibold text-brand-muted uppercase">Saldo Awal Kas</span>
                <span class="text-lg font-bold text-brand-text">Rp{{ number_format($startingCash, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-xs flex items-center space-x-4">
            <div class="p-3 @if($netIncreaseDecrease >= 0) bg-emerald-50 text-emerald-600 @else bg-red-50 text-red-600 @endif rounded-xl">
                <i data-lucide="@if($netIncreaseDecrease >= 0) trending-up @else trending-down @endif" class="w-6 h-6"></i>
            </div>
            <div>
                <span class="block text-xs font-semibold text-brand-muted uppercase">Kenaikan/Penurunan Bersih</span>
                <span class="text-lg font-bold @if($netIncreaseDecrease >= 0) text-emerald-600 @else text-red-600 @endif">
                    Rp{{ number_format($netIncreaseDecrease, 0, ',', '.') }}
                </span>
            </div>
        </div>
        <div class="bg-white border border-gray-100 rounded-2xl p-5 shadow-xs flex items-center space-x-4">
            <div class="p-3 bg-emerald-600 text-white rounded-xl">
                <i data-lucide="wallet" class="w-6 h-6"></i>
            </div>
            <div>
                <span class="block text-xs font-semibold text-brand-muted uppercase">Saldo Akhir Kas</span>
                <span class="text-lg font-bold text-brand-text">Rp{{ number_format($endingCash, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- Detailed Cash Flow Report Table -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-brand-text">Rincian Laporan Arus Kas</h3>
            <span class="text-xs text-brand-muted font-medium">Periode: {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-gray-100 text-brand-muted text-xs font-bold uppercase bg-brand-light/20">
                        <th class="px-6 py-3.5">Aktivitas dan Kategori Transaksi</th>
                        <th class="px-6 py-3.5 text-right">Nominal</th>
                        <th class="px-6 py-3.5 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <!-- SALDO AWAL -->
                    <tr class="bg-brand-light/10 font-bold text-brand-text">
                        <td class="px-6 py-4">SALDO AWAL KAS</td>
                        <td></td>
                        <td class="px-6 py-4 text-right">Rp{{ number_format($startingCash, 0, ',', '.') }}</td>
                    </tr>

                    <!-- 1. OPERASIONAL -->
                    <tr class="bg-gray-50/50">
                        <td colspan="3" class="px-6 py-3 font-extrabold text-brand-primary text-xs uppercase tracking-wider">
                            I. ARUS KAS DARI AKTIVITAS OPERASIONAL
                        </td>
                    </tr>
                    <!-- Penerimaan Operasional -->
                    <tr>
                        <td colspan="3" class="px-8 py-2 font-bold text-brand-text text-xs italic text-emerald-700">
                            Penerimaan Kas Operasional:
                        </td>
                    </tr>
                    @forelse ($operatingInflows as $inflow)
                        <tr>
                            <td class="px-10 py-2 text-brand-text font-medium">{{ $inflow->category_name }} ({{ $inflow->category_code }})</td>
                            <td class="px-6 py-2 text-right text-brand-text font-semibold">Rp{{ number_format($inflow->total, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-10 py-2 text-xs text-brand-muted italic" colspan="2">Tidak ada penerimaan operasional</td>
                            <td></td>
                        </tr>
                    @endforelse
                    <tr class="text-xs font-semibold text-brand-text">
                        <td class="px-8 py-2 font-bold">Total Penerimaan Kas Operasional</td>
                        <td class="px-6 py-2 text-right border-t border-dashed border-gray-200">Rp{{ number_format($totalOperatingInflows, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>

                    <!-- Pengeluaran Operasional -->
                    <tr>
                        <td colspan="3" class="px-8 py-2 font-bold text-brand-text text-xs italic text-red-700">
                            Pengeluaran Kas Operasional:
                        </td>
                    </tr>
                    @forelse ($operatingOutflows as $outflow)
                        <tr>
                            <td class="px-10 py-2 text-brand-text font-medium">{{ $outflow->category_name }} ({{ $outflow->category_code }})</td>
                            <td class="px-6 py-2 text-right text-brand-text font-semibold text-brand-danger">Rp{{ number_format($outflow->total, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-10 py-2 text-xs text-brand-muted italic" colspan="2">Tidak ada pengeluaran operasional</td>
                            <td></td>
                        </tr>
                    @endforelse
                    <tr class="text-xs font-semibold text-brand-text">
                        <td class="px-8 py-2 font-bold">Total Pengeluaran Kas Operasional</td>
                        <td class="px-6 py-2 text-right text-brand-danger border-t border-dashed border-gray-200">Rp{{ number_format($totalOperatingOutflows, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    <!-- Bersih Operasional -->
                    <tr class="font-bold bg-emerald-50/20 text-brand-text border-t border-gray-200">
                        <td class="px-6 py-3">Arus Kas Bersih dari Aktivitas Operasional</td>
                        <td></td>
                        <td class="px-6 py-3 text-right @if($netOperatingCash >= 0) text-brand-primary @else text-brand-danger @endif">
                            Rp{{ number_format($netOperatingCash, 0, ',', '.') }}
                        </td>
                    </tr>

                    <!-- 2. INVESTASI -->
                    <tr class="bg-gray-50/50">
                        <td colspan="3" class="px-6 py-3 font-extrabold text-brand-primary text-xs uppercase tracking-wider">
                            II. ARUS KAS DARI AKTIVITAS INVESTASI
                        </td>
                    </tr>
                    <!-- Penerimaan Investasi -->
                    @if($investingInflows->count() > 0)
                        <tr>
                            <td colspan="3" class="px-8 py-2 font-bold text-brand-text text-xs italic text-emerald-700">
                                Penerimaan Kas Investasi:
                            </td>
                        </tr>
                        @foreach ($investingInflows as $inflow)
                            <tr>
                                <td class="px-10 py-2 text-brand-text font-medium">{{ $inflow->category_name }} ({{ $inflow->category_code }})</td>
                                <td class="px-6 py-2 text-right text-brand-text font-semibold">Rp{{ number_format($inflow->total, 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                        @endforeach
                        <tr class="text-xs font-semibold text-brand-text">
                            <td class="px-8 py-2 font-bold">Total Penerimaan Kas Investasi</td>
                            <td class="px-6 py-2 text-right border-t border-dashed border-gray-200">Rp{{ number_format($totalInvestingInflows, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    @endif

                    <!-- Pengeluaran Investasi -->
                    <tr>
                        <td colspan="3" class="px-8 py-2 font-bold text-brand-text text-xs italic text-red-700">
                            Pengeluaran Kas Investasi:
                        </td>
                    </tr>
                    @forelse ($investingOutflows as $outflow)
                        <tr>
                            <td class="px-10 py-2 text-brand-text font-medium">{{ $outflow->category_name }} ({{ $outflow->category_code }})</td>
                            <td class="px-6 py-2 text-right text-brand-text font-semibold text-brand-danger">Rp{{ number_format($outflow->total, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-10 py-2 text-xs text-brand-muted italic" colspan="2">Tidak ada pengeluaran investasi (pembelian aset tetap)</td>
                            <td></td>
                        </tr>
                    @endforelse
                    <tr class="text-xs font-semibold text-brand-text">
                        <td class="px-8 py-2 font-bold">Total Pengeluaran Kas Investasi</td>
                        <td class="px-6 py-2 text-right text-brand-danger border-t border-dashed border-gray-200">Rp{{ number_format($totalInvestingOutflows, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    <!-- Bersih Investasi -->
                    <tr class="font-bold bg-emerald-50/20 text-brand-text border-t border-gray-200">
                        <td class="px-6 py-3">Arus Kas Bersih dari Aktivitas Investasi</td>
                        <td></td>
                        <td class="px-6 py-3 text-right @if($netInvestingCash >= 0) text-brand-primary @else text-brand-danger @endif">
                            Rp{{ number_format($netInvestingCash, 0, ',', '.') }}
                        </td>
                    </tr>

                    <!-- 3. PENDANAAN -->
                    <tr class="bg-gray-50/50">
                        <td colspan="3" class="px-6 py-3 font-extrabold text-brand-primary text-xs uppercase tracking-wider">
                            III. ARUS KAS DARI AKTIVITAS PENDANAAN
                        </td>
                    </tr>
                    <!-- Penerimaan Pendanaan -->
                    <tr>
                        <td colspan="3" class="px-8 py-2 font-bold text-brand-text text-xs italic text-emerald-700">
                            Penerimaan Kas Pendanaan:
                        </td>
                    </tr>
                    @forelse ($financingInflows as $inflow)
                        <tr>
                            <td class="px-10 py-2 text-brand-text font-medium">{{ $inflow->category_name }} ({{ $inflow->category_code }})</td>
                            <td class="px-6 py-2 text-right text-brand-text font-semibold">Rp{{ number_format($inflow->total, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-10 py-2 text-xs text-brand-muted italic" colspan="2">Tidak ada penerimaan pendanaan</td>
                            <td></td>
                        </tr>
                    @endforelse
                    <tr class="text-xs font-semibold text-brand-text">
                        <td class="px-8 py-2 font-bold">Total Penerimaan Kas Pendanaan</td>
                        <td class="px-6 py-2 text-right border-t border-dashed border-gray-200">Rp{{ number_format($totalFinancingInflows, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>

                    <!-- Pengeluaran Pendanaan -->
                    <tr>
                        <td colspan="3" class="px-8 py-2 font-bold text-brand-text text-xs italic text-red-700">
                            Pengeluaran Kas Pendanaan:
                        </td>
                    </tr>
                    @forelse ($financingOutflows as $outflow)
                        <tr>
                            <td class="px-10 py-2 text-brand-text font-medium">{{ $outflow->category_name }} ({{ $outflow->category_code }})</td>
                            <td class="px-6 py-2 text-right text-brand-text font-semibold text-brand-danger">Rp{{ number_format($outflow->total, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-10 py-2 text-xs text-brand-muted italic" colspan="2">Tidak ada pengeluaran pendanaan (pembayaran utang)</td>
                            <td></td>
                        </tr>
                    @endforelse
                    <tr class="text-xs font-semibold text-brand-text">
                        <td class="px-8 py-2 font-bold">Total Pengeluaran Kas Pendanaan</td>
                        <td class="px-6 py-2 text-right text-brand-danger border-t border-dashed border-gray-200">Rp{{ number_format($totalFinancingOutflows, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                    <!-- Bersih Pendanaan -->
                    <tr class="font-bold bg-emerald-50/20 text-brand-text border-t border-gray-200">
                        <td class="px-6 py-3">Arus Kas Bersih dari Aktivitas Pendanaan</td>
                        <td></td>
                        <td class="px-6 py-3 text-right @if($netFinancingCash >= 0) text-brand-primary @else text-brand-danger @endif">
                            Rp{{ number_format($netFinancingCash, 0, ',', '.') }}
                        </td>
                    </tr>

                    <!-- TOTAL REKAPITULASI -->
                    <tr class="bg-gray-100 font-extrabold text-brand-text border-t-2 border-gray-300 text-sm">
                        <td class="px-6 py-4 uppercase">Kenaikan / (Penurunan) Bersih Kas</td>
                        <td></td>
                        <td class="px-6 py-4 text-right @if($netIncreaseDecrease >= 0) text-emerald-700 @else text-brand-danger @endif">
                            Rp{{ number_format($netIncreaseDecrease, 0, ',', '.') }}
                        </td>
                    </tr>
                    <tr class="bg-brand-primary text-white font-extrabold text-base border-t border-emerald-800">
                        <td class="px-6 py-4 uppercase">SALDO AKHIR KAS</td>
                        <td></td>
                        <td class="px-6 py-4 text-right">Rp{{ number_format($endingCash, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

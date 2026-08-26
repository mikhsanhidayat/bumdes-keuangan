@extends('layouts.app', ['title' => 'Rekapitulasi Tahunan BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Laporan Keuangan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Rekap Tahunan</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Rekapitulasi Tahunan</h1>
            <p class="text-sm text-brand-muted">Perbandingan perkembangan total pendapatan dan pengeluaran BUMDes lintas tahun buku</p>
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
        <form action="{{ route('reports.yearly-recap') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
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
                <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                    Tampilkan Laporan
                </button>
                <a href="{{ route('reports.yearly-recap') }}" class="px-3 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors text-center flex items-center justify-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Report Table -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4 text-center" style="width: 20%;">Tahun Anggaran</th>
                        <th class="px-6 py-4 text-right">Total Pemasukan</th>
                        <th class="px-6 py-4 text-right">Total Pengeluaran</th>
                        <th class="px-6 py-4 text-right">Selisih (Surplus / Defisit)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($recap as $item)
                        <tr class="hover:bg-brand-light/10 transition-colors">
                            <td class="px-6 py-4 text-center font-bold text-brand-text">Tahun {{ $item['year'] }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-brand-primary">Rp{{ number_format($item['income'], 0, ',', '.') }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-brand-danger">Rp{{ number_format($item['expense'], 0, ',', '.') }}</td>
                            <td class="px-6 py-4 text-right font-extrabold @if($item['surplus'] > 0) text-brand-primary @elseif($item['surplus'] < 0) text-brand-danger @else text-brand-muted @endif">
                                Rp{{ number_format($item['surplus'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="bar-chart" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Belum ada data transaksi tahunan tercatat.</p>
                            </td>
                        </tr>
                    @endforelse
                    <!-- Grand Total -->
                    <tr class="bg-brand-light/30 border-t border-gray-200 font-extrabold text-brand-text">
                        <td class="px-6 py-4 text-center">TOTAL AKUMULASI</td>
                        <td class="px-6 py-4 text-right text-brand-primary">Rp{{ number_format($grandTotalIncome, 0, ',', '.') }}</td>
                        <td class="px-6 py-4 text-right text-brand-danger">Rp{{ number_format($grandTotalExpense, 0, ',', '.') }}</td>
                        <td class="px-6 py-4 text-right @if(($grandTotalIncome - $grandTotalExpense) > 0) text-brand-primary @elseif(($grandTotalIncome - $grandTotalExpense) < 0) text-brand-danger @else text-brand-muted @endif">
                            Rp{{ number_format($grandTotalIncome - $grandTotalExpense, 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@extends('layouts.app', ['title' => 'Rekapitulasi Bulanan BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Laporan Keuangan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Rekap Bulanan</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Rekapitulasi Bulanan</h1>
            <p class="text-sm text-brand-muted">Ringkasan total pemasukan, total pengeluaran, dan surplus/defisit BUMDes per bulan</p>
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
        <form action="{{ route('reports.monthly-recap') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            <div>
                <label for="year" class="block text-xs font-semibold text-brand-text mb-1">Tahun Anggaran <span class="text-brand-danger">*</span></label>
                <select name="year" id="year" required class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    @foreach ($fiscalYears as $fy)
                        <option value="{{ $fy->year }}" {{ $year == $fy->year ? 'selected' : '' }}>Tahun {{ $fy->year }}</option>
                    @endforeach
                </select>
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
                <a href="{{ route('reports.monthly-recap') }}" class="px-3 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors text-center flex items-center justify-center">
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
                        <th class="px-6 py-4 text-center" style="width: 10%;">No</th>
                        <th class="px-6 py-4">Bulan</th>
                        <th class="px-6 py-4 text-right">Total Pemasukan</th>
                        <th class="px-6 py-4 text-right">Total Pengeluaran</th>
                        <th class="px-6 py-4 text-right">Selisih (Surplus / Defisit)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($recap as $item)
                        <tr class="hover:bg-brand-light/10 transition-colors">
                            <td class="px-6 py-4 text-center text-brand-muted font-bold">{{ $item['num'] }}</td>
                            <td class="px-6 py-4 font-bold text-brand-text">{{ $item['name'] }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-brand-primary">Rp{{ number_format($item['income'], 0, ',', '.') }}</td>
                            <td class="px-6 py-4 text-right font-semibold text-brand-danger">Rp{{ number_format($item['expense'], 0, ',', '.') }}</td>
                            <td class="px-6 py-4 text-right font-extrabold @if($item['surplus'] > 0) text-brand-primary @elseif($item['surplus'] < 0) text-brand-danger @else text-brand-muted @endif">
                                Rp{{ number_format($item['surplus'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                    <!-- Grand Total -->
                    <tr class="bg-brand-light/30 border-t border-gray-200 font-extrabold text-brand-text">
                        <td colspan="2" class="px-6 py-4 text-center">TOTAL KESELURUHAN</td>
                        <td class="px-6 py-4 text-right text-brand-primary">Rp{{ number_format($totalIncome, 0, ',', '.') }}</td>
                        <td class="px-6 py-4 text-right text-brand-danger">Rp{{ number_format($totalExpense, 0, ',', '.') }}</td>
                        <td class="px-6 py-4 text-right @if(($totalIncome - $totalExpense) > 0) text-brand-primary @elseif(($totalIncome - $totalExpense) < 0) text-brand-danger @else text-brand-muted @endif">
                            Rp{{ number_format($totalIncome - $totalExpense, 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

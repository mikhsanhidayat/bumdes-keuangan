@extends('layouts.app', ['title' => 'Laporan Laba Rugi BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Laporan Keuangan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Laba Rugi</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Laporan Laba Rugi Sederhana</h1>
            <p class="text-sm text-brand-muted">Kalkulasi selisih total pendapatan operasional dengan total beban operasional</p>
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
        <form action="{{ route('reports.profit-loss') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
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
                <a href="{{ route('reports.profit-loss') }}" class="px-3 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors text-center flex items-center justify-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Report Columns Layout -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        
        <!-- A. Pendapatan (Income) Card -->
        <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 bg-emerald-50/50 border-b border-gray-100 flex items-center space-x-2.5">
                    <i data-lucide="arrow-down-circle" class="w-5 h-5 text-brand-primary"></i>
                    <h3 class="font-bold text-brand-text">I. PENDAPATAN OPERASIONAL</h3>
                </div>
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                            <th class="px-6 py-3">Nama Kategori</th>
                            <th class="px-6 py-3 text-right">Jumlah Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($incomes as $inc)
                            <tr>
                                <td class="px-6 py-3 font-semibold text-brand-text">{{ $inc->category_name }}</td>
                                <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($inc->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-6 py-8 text-center text-brand-muted text-xs">
                                    Tidak ada pendapatan operasional tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-brand-light/35 border-t border-gray-100 flex justify-between items-center font-extrabold text-brand-text">
                <span>TOTAL PENDAPATAN</span>
                <span class="text-brand-primary">Rp{{ number_format($totalIncome, 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- B. Beban (Expense) Card -->
        <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 bg-red-50/50 border-b border-gray-100 flex items-center space-x-2.5">
                    <i data-lucide="arrow-up-circle" class="w-5 h-5 text-brand-danger"></i>
                    <h3 class="font-bold text-brand-text">II. BEBAN OPERASIONAL</h3>
                </div>
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                            <th class="px-6 py-3">Nama Kategori</th>
                            <th class="px-6 py-3 text-right">Jumlah Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($expenses as $exp)
                            <tr>
                                <td class="px-6 py-3 font-semibold text-brand-text">{{ $exp->category_name }}</td>
                                <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($exp->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-6 py-8 text-center text-brand-muted text-xs">
                                    Tidak ada beban operasional tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-brand-light/35 border-t border-gray-100 flex justify-between items-center font-extrabold text-brand-text">
                <span>TOTAL BEBAN OPERASIONAL</span>
                <span class="text-brand-danger">Rp{{ number_format($totalExpense, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- C. Net Profit/Loss Card -->
    <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 font-bold border-l-4 @if($netProfit >= 0) border-brand-primary bg-emerald-50/20 @else border-brand-danger bg-red-50/20 @endif">
        <div>
            <h3 class="text-base text-brand-text uppercase tracking-wider">III. ESTIMASI LABA / RUGI BERJALAN NETTO</h3>
            <p class="text-xs text-brand-muted mt-1">Laba bersih operasional (Pendapatan - Beban) pada periode filter</p>
        </div>
        <span class="text-2xl font-extrabold shrink-0 @if($netProfit >= 0) text-brand-primary @else text-brand-danger @endif">
            Rp{{ number_format($netProfit, 0, ',', '.') }}
        </span>
    </div>
</div>
@endsection

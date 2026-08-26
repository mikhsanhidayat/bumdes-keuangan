@extends('layouts.app', ['title' => 'Laporan Neraca BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Laporan Keuangan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Neraca Sederhana</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Laporan Neraca Sederhana</h1>
            <p class="text-sm text-brand-muted">Posisi aset (Aktiva) berbanding kewajiban & modal (Pasiva) BUMDes per tanggal tertentu</p>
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
        <form action="{{ route('reports.balance-sheet') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            <div>
                <label for="as_of_date" class="block text-xs font-semibold text-brand-text mb-1">Per Tanggal (As of Date) <span class="text-brand-danger">*</span></label>
                <input type="date" name="as_of_date" id="as_of_date" value="{{ $asOfDate }}" required
                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
            </div>
            <div class="flex space-x-2">
                <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                    Tampilkan Neraca
                </button>
                <a href="{{ route('reports.balance-sheet') }}" class="px-3 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors text-center flex items-center justify-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Balance Status Notice -->
    <div class="p-4 rounded-xl border flex items-center space-x-3 shadow-xs font-bold @if($discrepancy < 0.01) bg-emerald-50 border-emerald-100 text-brand-primary @else bg-red-50 border-red-100 text-brand-danger @endif">
        @if($discrepancy < 0.01)
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0"><path d="M20 13c0 5-3.5 7.5-7.66 9.7a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 .76-.97l8-2a1 1 0 0 1 .48 0l8 2A1 1 0 0 1 20 6z"/><path d="m9 12 2 2 4-4"/></svg>
            <span>STATUS NERACA: SEIMBANG (BALANCED)</span>
        @else
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0"><path d="M20 13c0 5-3.5 7.5-7.66 9.7a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 .76-.97l8-2a1 1 0 0 1 .48 0l8 2A1 1 0 0 1 20 6z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
            <span>STATUS NERACA: TIDAK SEIMBANG! SELISIH SEBESAR Rp{{ number_format($discrepancy, 0, ',', '.') }}</span>
        @endif
    </div>

    <!-- Balance sheet structure -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        
        <!-- Left Side: Aktiva (Aset) -->
        <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center space-x-2.5">
                    <i data-lucide="scale" class="w-5 h-5 text-brand-primary"></i>
                    <h3 class="font-bold text-brand-text">I. AKTIVA (ASET BUMDES)</h3>
                </div>
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                            <th class="px-6 py-3">Komponen Aset</th>
                            <th class="px-6 py-3 text-right">Jumlah Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr>
                            <td class="px-6 py-3 font-semibold text-brand-text">Kas Bersama (Running)</td>
                            <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($cashBalance, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-brand-text">Persediaan Barang</td>
                            <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($inventory, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-brand-text">Piutang & Aset Non-Kas Lain</td>
                            <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($otherAssets, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-brand-text">Aset Tetap Fisik (Aktif)</td>
                            <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($fixedAssets, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-brand-light/35 border-t border-gray-100 flex justify-between items-center font-extrabold text-brand-text">
                <span>TOTAL AKTIVA</span>
                <span class="text-brand-primary">Rp{{ number_format($totalAktiva, 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Right Side: Pasiva -->
        <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center space-x-2.5">
                    <i data-lucide="landmark" class="w-5 h-5 text-brand-primary"></i>
                    <h3 class="font-bold text-brand-text">II. PASIVA (KEWAJIBAN & MODAL)</h3>
                </div>
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                            <th class="px-6 py-3">Komponen Kewajiban & Modal</th>
                            <th class="px-6 py-3 text-right">Jumlah Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr>
                            <td class="px-6 py-3 font-semibold text-brand-text">Kewajiban / Utang</td>
                            <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($liabilities, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-brand-text">Modal Awal BUMDes</td>
                            <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($initialCapital, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-brand-text">Modal Penyertaan Tambahan</td>
                            <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($additionalCapital, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-brand-text">Laba Ditahan (Tahun Lalu)</td>
                            <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($retainedEarnings, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 font-semibold text-brand-text">Laba Rugi Berjalan (Tahun Ini)</td>
                            <td class="px-6 py-3 text-right font-bold text-brand-text">Rp{{ number_format($currentProfit, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-brand-light/35 border-t border-gray-100 flex justify-between items-center font-extrabold text-brand-text">
                <span>TOTAL PASIVA</span>
                <span class="text-brand-primary">Rp{{ number_format($totalPasiva, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
</div>
@endsection

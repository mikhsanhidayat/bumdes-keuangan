@extends('layouts.app', ['title' => 'Buku Kas Harian BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Laporan Keuangan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Buku Kas Harian</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Buku Kas Harian</h1>
            <p class="text-sm text-brand-muted">Laporan mutasi kas masuk, keluar, dan saldo berjalan (running balance) BUMDes</p>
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
        <form action="{{ route('reports.cash-book') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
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
                <a href="{{ route('reports.cash-book') }}" class="px-3 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors text-center flex items-center justify-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Report Table -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4">No Transaksi</th>
                        <th class="px-6 py-4">Tanggal</th>
                        <th class="px-6 py-4">Unit Usaha</th>
                        <th class="px-6 py-4">Kategori</th>
                        <th class="px-6 py-4">Penerima/Penyetor & Keterangan</th>
                        <th class="px-6 py-4 text-right">Masuk (Income)</th>
                        <th class="px-6 py-4 text-right">Keluar (Expense)</th>
                        <th class="px-6 py-4 text-right">Saldo Berjalan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    <!-- Starting Balance -->
                    <tr class="bg-brand-light/20 font-semibold text-brand-text">
                        <td colspan="5" class="px-6 py-4 text-brand-muted font-bold uppercase text-xs">
                            SALDO AWAL (SEBELUM PERIODE INI)
                        </td>
                        <td class="px-6 py-4 text-right"></td>
                        <td class="px-6 py-4 text-right"></td>
                        <td class="px-6 py-4 text-right font-extrabold text-brand-text">
                            Rp{{ number_format($startingBalance, 0, ',', '.') }}
                        </td>
                    </tr>
                    
                    @forelse ($transactions as $trx)
                        <tr class="hover:bg-brand-light/10 transition-colors">
                            <td class="px-6 py-4 font-bold text-brand-primary uppercase">
                                <a href="{{ route('transactions.show', $trx->id) }}" class="hover:underline">
                                    {{ $trx->transaction_number }}
                                </a>
                            </td>
                            <td class="px-6 py-4 text-brand-muted font-medium">
                                {{ \Carbon\Carbon::parse($trx->transaction_date)->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 font-semibold text-brand-text">
                                {{ $trx->businessUnit->name }}
                            </td>
                            <td class="px-6 py-4 text-xs font-bold text-brand-muted">
                                {{ $trx->transactionCategory->name }}
                            </td>
                            <td class="px-6 py-4 space-y-0.5">
                                <div class="font-bold text-brand-text">{{ $trx->recipient_payer_name }}</div>
                                <div class="text-xs text-brand-muted max-w-xs truncate" title="{{ $trx->description }}">{{ $trx->description }}</div>
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-brand-primary">
                                {{ $trx->type === 'income' ? 'Rp' . number_format($trx->amount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-brand-danger">
                                {{ $trx->type === 'expense' ? 'Rp' . number_format($trx->amount, 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-6 py-4 text-right font-extrabold text-brand-text">
                                Rp{{ number_format($trx->running_balance, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="book-open" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Tidak ada transaksi tercatat dalam periode filter.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

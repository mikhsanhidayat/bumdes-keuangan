@extends('layouts.app', ['title' => 'Laporan Koreksi Transaksi BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Laporan Keuangan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Riwayat Koreksi</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Laporan Riwayat Koreksi</h1>
            <p class="text-sm text-brand-muted">Audit log riwayat transaksi yang mengalami perubahan nominal, kategori, atau unit usaha</p>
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
        <form action="{{ route('reports.corrections-list') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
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
            <div class="flex space-x-2">
                <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                    Tampilkan Laporan
                </button>
                <a href="{{ route('reports.corrections-list') }}" class="px-3 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors text-center flex items-center justify-center">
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
                        <th class="px-6 py-4 text-center">Tanggal Koreksi</th>
                        <th class="px-6 py-4">Transaksi Sumber</th>
                        <th class="px-6 py-4">Transaksi Pembalik</th>
                        <th class="px-6 py-4">Transaksi Pengganti</th>
                        <th class="px-6 py-4 text-right">Nominal Asal</th>
                        <th class="px-6 py-4 text-right">Nominal Baru</th>
                        <th class="px-6 py-4">Alasan Koreksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($corrections as $corr)
                        <tr class="hover:bg-brand-light/10 transition-colors">
                            <td class="px-6 py-4 text-center text-brand-muted font-medium">
                                {{ \Carbon\Carbon::parse($corr->created_at)->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 font-bold text-brand-text">
                                <a href="{{ route('transactions.show', $corr->sourceTransaction->id) }}" class="hover:underline">
                                    {{ $corr->sourceTransaction->transaction_number }}
                                </a>
                                <div class="text-[10px] text-brand-muted font-semibold uppercase">{{ $corr->sourceTransaction->businessUnit->code }}</div>
                            </td>
                            <td class="px-6 py-4 font-bold text-brand-danger">
                                <a href="{{ route('transactions.show', $corr->reversingTransaction->id) }}" class="hover:underline">
                                    {{ $corr->reversingTransaction->transaction_number }}
                                </a>
                            </td>
                            <td class="px-6 py-4 font-bold text-brand-primary">
                                <a href="{{ route('transactions.show', $corr->replacementTransaction->id) }}" class="hover:underline">
                                    {{ $corr->replacementTransaction->transaction_number }}
                                </a>
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-brand-danger">
                                Rp{{ number_format($corr->sourceTransaction->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-right font-bold text-brand-primary">
                                Rp{{ number_format($corr->replacementTransaction->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 text-brand-text font-medium text-xs max-w-xs truncate" title="{{ $corr->reason }}">
                                {{ $corr->reason }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="edit-2" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Tidak ada riwayat koreksi terdaftar dalam periode audit.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

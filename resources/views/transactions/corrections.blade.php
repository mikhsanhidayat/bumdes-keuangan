@extends('layouts.app', ['title' => 'Riwayat Koreksi Transaksi'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <a href="{{ route('transactions.index') }}" class="hover:text-brand-primary">Transaksi</a>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Transaksi Koreksi</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-brand-text">Riwayat Transaksi Koreksi</h1>
        <p class="text-sm text-brand-muted">Riwayat audit pembetulan pencatatan keuangan menggunakan transaksi pembalik dan pengganti</p>
    </div>

    <!-- Info Guidelines -->
    <div class="p-4 bg-orange-50 border-l-4 border-orange-500 rounded-r-xl text-orange-800 text-sm flex items-start space-x-3">
        <i data-lucide="info" class="w-5 h-5 shrink-0 mt-0.5"></i>
        <div>
            Setiap pembetulan transaksi menghasilkan **3 entitas yang saling terikat**: Transaksi Sumber (yang salah), Transaksi Pembalik (yang menetralkan saldo), dan Transaksi Pengganti (yang benar). Alur ini menjamin kepatuhan audit karena mutasi salah tidak dihapus secara siluman melainkan dinegasikan secara terbuka.
        </div>
    </div>

    <!-- Corrections Table Card -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4">Transaksi Sumber (Salah)</th>
                        <th class="px-6 py-4">Transaksi Pembalik</th>
                        <th class="px-6 py-4">Transaksi Pengganti (Valid)</th>
                        <th class="px-6 py-4">Alasan Koreksi</th>
                        <th class="px-6 py-4">Waktu Koreksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse ($corrections as $cor)
                        <tr class="hover:bg-brand-light/20 transition-colors">
                            <!-- Source -->
                            <td class="px-6 py-4 space-y-1">
                                <a href="{{ route('transactions.show', $cor->source_transaction_id) }}" class="font-bold text-brand-danger hover:underline">
                                    {{ $cor->sourceTransaction->transaction_number }}
                                </a>
                                <div class="text-[10px] text-brand-muted font-bold capitalize">
                                    Nominal Asli: Rp{{ number_format($cor->sourceTransaction->amount, 0, ',', '.') }}
                                </div>
                            </td>
                            <!-- Reversing -->
                            <td class="px-6 py-4 space-y-1">
                                <a href="{{ route('transactions.show', $cor->reversing_transaction_id) }}" class="font-bold text-orange-600 hover:underline">
                                    {{ $cor->reversingTransaction->transaction_number }}
                                </a>
                                <div class="text-[10px] text-brand-muted font-bold">
                                    Pembalik Kas ({{ $cor->reversingTransaction->type === 'income' ? 'Masuk' : 'Keluar' }})
                                </div>
                            </td>
                            <!-- Replacement -->
                            <td class="px-6 py-4 space-y-1">
                                @if($cor->replacementTransaction)
                                    <a href="{{ route('transactions.show', $cor->replacement_transaction_id) }}" class="font-bold text-brand-primary hover:underline">
                                        {{ $cor->replacementTransaction->transaction_number }}
                                    </a>
                                    <div class="text-[10px] text-brand-muted font-bold capitalize">
                                        Nominal Baru: Rp{{ number_format($cor->replacementTransaction->amount, 0, ',', '.') }}
                                    </div>
                                @else
                                    <span class="text-brand-muted italic">Tidak Ada Pengganti</span>
                                @endif
                            </td>
                            <!-- Reason -->
                            <td class="px-6 py-4 text-xs font-semibold text-brand-text max-w-xs truncate" title="{{ $cor->reason }}">
                                "{{ $cor->reason }}"
                            </td>
                            <!-- Date & User -->
                            <td class="px-6 py-4 space-y-0.5 text-xs text-brand-muted">
                                <div class="font-semibold text-brand-text">
                                    {{ \Carbon\Carbon::parse($cor->created_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                                </div>
                                <div class="text-[10px]">
                                    Oleh: {{ $cor->sourceTransaction->creator->name }}
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="history" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Tidak Ada Riwayat Koreksi Transaksi</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($corrections->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-brand-light/20">
                {{ $corrections->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

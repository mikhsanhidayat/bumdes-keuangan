@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
<div class="space-y-8">
    <!-- Welcome Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Ringkasan Keuangan BUMDes</h1>
            <p class="text-sm text-brand-muted">
                @if($activeYear)
                    Tahun Buku Aktif: <span class="font-bold text-brand-primary">{{ $activeYear->year }}</span> (Status: {{ $activeYear->status === 'active' ? 'AKTIF' : 'DIBUKA KEMBALI' }})
                @else
                    <span class="text-brand-danger font-semibold">Tahun Buku Tidak Aktif</span>
                @endif
            </p>
        </div>
        <div class="flex items-center space-x-3 text-xs text-brand-muted font-semibold bg-white px-3 py-2 border border-gray-100 rounded-xl shadow-xs">
            <i data-lucide="clock" class="w-4 h-4 text-brand-primary"></i>
            <span>Hari ini: {{ \Carbon\Carbon::now()->format('d M Y') }}</span>
        </div>
    </div>

    <!-- Alert / System Notices -->
    @if ($hasDiscrepancy)
        <div class="p-4 bg-red-50 border-l-4 border-brand-danger rounded-r-xl text-brand-danger text-sm flex items-start space-x-3 shadow-xs">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0 mt-0.5"><path d="M20 13c0 5-3.5 7.5-7.66 9.7a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 .76-.97l8-2a1 1 0 0 1 .48 0l8 2A1 1 0 0 1 20 6z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
            <div>
                <span class="font-bold">Peringatan Keseimbangan Saldo Neraca!</span>
                <p class="text-xs mt-1 text-red-800">
                    Saldo awal neraca tahun buku {{ $yearVal }} saat ini tidak seimbang (Unbalanced) dengan selisih nominal sebesar <span class="font-extrabold">Rp{{ number_format($discrepancyAmount, 0, ',', '.') }}</span>. 
                    Harap perbaiki neraca Anda di halaman <a href="{{ route('balances.index') }}" class="underline font-bold hover:text-brand-danger">Saldo Neraca</a> agar pencatatan tetap akurat dan audit-safe.
                </p>
            </div>
        </div>
    @elseif (!$activeYear)
        <div class="p-4 bg-orange-50 border-l-4 border-orange-500 rounded-r-xl text-orange-700 text-sm flex items-start space-x-3 shadow-xs">
            <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
            <div>
                <span class="font-bold">Periode Buku Tidak Aktif!</span>
                <p class="text-xs mt-1">
                    Silakan buka periode tahun buku baru di menu <a href="{{ route('settings.fiscal-years') }}" class="underline font-bold hover:text-orange-900">Tahun Buku</a> untuk memulai pencatatan transaksi keuangan.
                </p>
            </div>
        </div>
    @else
        <div class="p-4 bg-emerald-50 border-l-4 border-brand-primary rounded-r-xl text-brand-primary text-sm flex items-start space-x-3 shadow-xs">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0 mt-0.5"><path d="M20 13c0 5-3.5 7.5-7.66 9.7a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 .76-.97l8-2a1 1 0 0 1 .48 0l8 2A1 1 0 0 1 20 6z"/><path d="m9 12 2 2 4-4"/></svg>
            <div>
                <span class="font-bold">Sistem Berjalan Normal.</span> Semua data saldo awal neraca tahun buku {{ $activeYear->year }} terpantau seimbang sempurna.
            </div>
        </div>
    @endif

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Stat Card 1: Saldo Kas Bersama -->
        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-brand-primary"></div>
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-brand-muted uppercase tracking-wider">Saldo Kas BUMDes</p>
                    <h3 class="text-xl font-extrabold text-brand-text mt-2">Rp{{ number_format($cashBalance, 0, ',', '.') }}</h3>
                </div>
                <div class="w-10 h-10 bg-emerald-50 rounded-xl flex items-center justify-center text-brand-primary">
                    <i data-lucide="wallet" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-xs font-semibold text-brand-muted">
                <span>Kumulatif kas di seluruh unit usaha</span>
            </div>
        </div>

        <!-- Stat Card 2: Pemasukan Bulan Ini -->
        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-blue-500"></div>
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-brand-muted uppercase tracking-wider">Pemasukan Bulan Ini</p>
                    <h3 class="text-xl font-extrabold text-brand-text mt-2 text-blue-600">Rp{{ number_format($incomeThisMonth, 0, ',', '.') }}</h3>
                </div>
                <div class="w-10 h-10 bg-blue-50 rounded-xl flex items-center justify-center text-blue-600">
                    <i data-lucide="arrow-down-circle" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-xs font-semibold text-brand-muted">
                <span>Mutasi masuk periode {{ \Carbon\Carbon::now()->format('M Y') }}</span>
            </div>
        </div>

        <!-- Stat Card 3: Pengeluaran Bulan Ini -->
        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-brand-danger"></div>
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-brand-muted uppercase tracking-wider">Pengeluaran Bulan Ini</p>
                    <h3 class="text-xl font-extrabold text-brand-text mt-2 text-brand-danger">Rp{{ number_format($expenseThisMonth, 0, ',', '.') }}</h3>
                </div>
                <div class="w-10 h-10 bg-red-50 rounded-xl flex items-center justify-center text-brand-danger">
                    <i data-lucide="arrow-up-circle" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-xs font-semibold text-brand-muted">
                <span>Mutasi keluar periode {{ \Carbon\Carbon::now()->format('M Y') }}</span>
            </div>
        </div>

        <!-- Stat Card 4: Estimasi Laba Berjalan -->
        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1.5 h-full bg-brand-purple"></div>
            <div class="flex justify-between items-start">
                <div>
                    <p class="text-xs font-bold text-brand-muted uppercase tracking-wider">Estimasi Laba Berjalan</p>
                    <h3 class="text-xl font-extrabold text-brand-text mt-2 text-brand-purple">Rp{{ number_format($estimatedProfit, 0, ',', '.') }}</h3>
                </div>
                <div class="w-10 h-10 bg-indigo-50 rounded-xl flex items-center justify-center text-brand-purple">
                    <i data-lucide="trending-up" class="w-5 h-5"></i>
                </div>
            </div>
            <div class="mt-4 flex items-center text-xs font-semibold text-brand-muted">
                <span>Laba operasional tahun buku {{ $yearVal }}</span>
            </div>
        </div>
    </div>

    <!-- Main Content Layout Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Graph Area -->
        <div class="lg:col-span-2 bg-white border border-gray-100 rounded-2xl p-6 shadow-xs space-y-4 min-w-0 overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                <h3 class="font-bold text-brand-text">Grafik Pemasukan vs Pengeluaran</h3>
                <span class="text-xs text-brand-muted">Tahun Buku: {{ $yearVal }}</span>
            </div>
            <!-- Chart Container -->
            <div id="financial-trend-chart" class="h-80"></div>
        </div>

        <!-- Cash Balances per Unit Usaha -->
        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs space-y-4 min-w-0 overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                <h3 class="font-bold text-brand-text">Kas Per Unit Usaha</h3>
                <i data-lucide="layers" class="w-4 h-4 text-brand-muted"></i>
            </div>
            <div class="divide-y divide-gray-100 max-h-80 overflow-y-auto pr-1 space-y-3">
                @forelse ($unitBalances as $ub)
                    <div class="flex items-center justify-between py-2.5 text-sm">
                        <div class="min-w-0 pr-2">
                            <p class="font-bold text-brand-text truncate">{{ $ub['name'] }}</p>
                            <p class="text-[10px] text-brand-muted font-semibold uppercase">{{ $ub['code'] }}</p>
                        </div>
                        <span class="font-extrabold shrink-0 @if($ub['balance'] > 0) text-brand-primary @elseif($ub['balance'] < 0) text-brand-danger @else text-brand-muted @endif">
                            Rp{{ number_format($ub['balance'], 0, ',', '.') }}
                        </span>
                    </div>
                @empty
                    <div class="py-8 text-center text-brand-muted text-xs">
                        Tidak ada unit usaha yang terdaftar
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Latest Transactions List -->
    <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between border-b border-gray-100 pb-4">
            <h3 class="font-bold text-brand-text">Transaksi Keuangan Terbaru</h3>
            <a href="{{ route('transactions.index') }}" class="text-xs font-bold text-brand-primary hover:text-brand-dark transition-colors flex items-center space-x-1">
                <span>Lihat Semua</span>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-brand-light/55 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-4 py-3">No Transaksi</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Unit Usaha</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Pihak Kedua</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($latestTransactions as $trx)
                        <tr class="hover:bg-brand-light/10 transition-colors">
                            <td class="px-4 py-3 font-bold text-brand-primary uppercase">
                                <a href="{{ route('transactions.show', $trx->id) }}" class="hover:underline">
                                    {{ $trx->transaction_number }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-brand-muted font-medium">
                                {{ \Carbon\Carbon::parse($trx->transaction_date)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3 font-semibold text-brand-text">
                                {{ $trx->businessUnit->name }}
                            </td>
                            <td class="px-4 py-3 text-xs font-bold text-brand-muted">
                                {{ $trx->transactionCategory->name }}
                            </td>
                            <td class="px-4 py-3 text-brand-text font-medium">
                                {{ $trx->recipient_payer_name }}
                            </td>
                            <td class="px-4 py-3 text-right font-extrabold @if($trx->type === 'income') text-brand-primary @else text-brand-danger @endif">
                                {{ $trx->type === 'income' ? '+' : '-' }}Rp{{ number_format($trx->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($trx->status === 'recorded')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-brand-primary">
                                        Tercatat
                                    </span>
                                @elseif ($trx->status === 'corrected')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-orange-50 text-orange-600">
                                        Dikoreksi
                                    </span>
                                @elseif ($trx->status === 'reversing')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-red-50 text-brand-danger">
                                        Pembalik
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-600">
                                        Pengganti
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-brand-muted">
                                <i data-lucide="inbox" class="w-8 h-8 mx-auto mb-2 text-brand-muted/40"></i>
                                <p class="font-bold">Belum ada transaksi tercatat</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Scripts Section (Load ApexCharts) -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        var options = {
            series: [{
                name: 'Pemasukan (Income)',
                data: @json($chartIncome)
            }, {
                name: 'Pengeluaran (Expense)',
                data: @json($chartExpense)
            }],
            chart: {
                type: 'bar',
                height: 320,
                toolbar: {
                    show: false
                },
                fontFamily: 'Plus Jakarta Sans, sans-serif'
            },
            colors: ['#10b981', '#ef4444'],
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    endingShape: 'rounded',
                    borderRadius: 4
                },
            },
            dataLabels: {
                enabled: false
            },
            stroke: {
                show: true,
                width: 2,
                colors: ['transparent']
            },
            xaxis: {
                categories: @json($chartCategories),
                labels: {
                    style: {
                        colors: '#64748b',
                        fontWeight: 600
                    }
                }
            },
            yaxis: {
                title: {
                    text: 'Rupiah (Rp)',
                    style: {
                        color: '#64748b',
                        fontWeight: 700
                    }
                },
                labels: {
                    formatter: function (value) {
                        if (value >= 1e9) {
                            return "Rp " + (value / 1e9).toFixed(1).replace('.0', '') + " M";
                        }
                        if (value >= 1e6) {
                            return "Rp " + (value / 1e6).toFixed(1).replace('.0', '') + " Jt";
                        }
                        if (value >= 1e3) {
                            return "Rp " + (value / 1e3).toFixed(1).replace('.0', '') + " Rb";
                        }
                        return "Rp " + value;
                    },
                    style: {
                        colors: '#64748b',
                        fontWeight: 600
                    }
                }
            },
            fill: {
                opacity: 1
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return "Rp " + new Intl.NumberFormat('id-ID').format(val);
                    }
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'center',
                labels: {
                    colors: '#1e293b',
                    useSeriesColors: false
                },
                fontFamily: 'Plus Jakarta Sans, sans-serif',
                fontWeight: 600
            },
            grid: {
                borderColor: '#f1f5f9'
            }
        };

        var chart = new ApexCharts(document.querySelector("#financial-trend-chart"), options);
        chart.render();
    });
</script>
@endsection

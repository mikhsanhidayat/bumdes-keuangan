@extends('reports.pdf.layout')

@section('title', 'Buku Kas Harian BUMDes')

@section('report_name', 'Buku Kas Harian')

@section('report_meta')
    Periode: {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
    @if($selectedUnit)
        | Unit Usaha: {{ $selectedUnit->name }}
    @else
        | Unit Usaha: Semua Unit
    @endif
@endsection

@section('main_content')
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 10%;">No. Transaksi</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 15%;">Unit Usaha</th>
                <th style="width: 15%;">Kategori</th>
                <th style="width: 25%;">Keterangan &amp; Pihak Kedua</th>
                <th style="width: 12%; text-align: right;">Masuk (Income)</th>
                <th style="width: 12%; text-align: right;">Keluar (Expense)</th>
                <th style="width: 12%; text-align: right;">Saldo</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="5" class="font-bold" style="background-color: #f8fafc;">SALDO AWAL (SEBELUM PERIODE)</td>
                <td style="background-color: #f8fafc;"></td>
                <td style="background-color: #f8fafc;"></td>
                <td class="text-right font-bold" style="background-color: #f8fafc;">
                    Rp{{ number_format($startingBalance, 0, ',', '.') }}
                </td>
            </tr>
            @forelse ($transactions as $trx)
                <tr>
                    <td class="font-bold">{{ $trx->transaction_number }}</td>
                    <td>{{ \Carbon\Carbon::parse($trx->transaction_date)->format('d M Y') }}</td>
                    <td>{{ $trx->businessUnit->name }}</td>
                    <td>{{ $trx->transactionCategory->name }}</td>
                    <td>
                        <div><strong>{{ $trx->recipient_payer_name }}</strong></div>
                        <div style="font-size: 8px; color: #64748b;">{{ $trx->description }}</div>
                    </td>
                    <td class="text-right text-emerald">
                        {{ $trx->type === 'income' ? 'Rp' . number_format($trx->amount, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right text-red">
                        {{ $trx->type === 'expense' ? 'Rp' . number_format($trx->amount, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right font-bold">
                        Rp{{ number_format($trx->running_balance, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px;">Tidak ada data transaksi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection

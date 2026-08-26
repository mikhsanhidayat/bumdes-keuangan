@extends('reports.pdf.layout')

@section('title', 'Laporan Riwayat Koreksi Transaksi BUMDes')

@section('report_name', 'Daftar Audit Riwayat Koreksi Transaksi')

@section('report_meta')
    Periode Audit: {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
@endsection

@section('main_content')
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 10%; text-align: center;">Tanggal Koreksi</th>
                <th style="width: 15%;">Transaksi Asal (Dikoreksi)</th>
                <th style="width: 15%;">Transaksi Pembalik</th>
                <th style="width: 15%;">Transaksi Pengganti</th>
                <th style="width: 15%; text-align: right;">Nominal Lama</th>
                <th style="width: 15%; text-align: right;">Nominal Baru</th>
                <th style="width: 15%;">Alasan Koreksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($corrections as $corr)
                <tr>
                    <td class="text-center">{{ \Carbon\Carbon::parse($corr->created_at)->format('d M Y') }}</td>
                    <td class="font-bold">
                        <div>{{ $corr->sourceTransaction->transaction_number }}</div>
                        <div style="font-size: 8px; color: #64748b;">{{ $corr->sourceTransaction->businessUnit->name }}</div>
                    </td>
                    <td class="font-bold text-red">
                        {{ $corr->reversingTransaction->transaction_number }}
                    </td>
                    <td class="font-bold text-emerald">
                        {{ $corr->replacementTransaction->transaction_number }}
                    </td>
                    <td class="text-right text-red">
                        Rp{{ number_format($corr->sourceTransaction->amount, 0, ',', '.') }}
                    </td>
                    <td class="text-right text-emerald">
                        Rp{{ number_format($corr->replacementTransaction->amount, 0, ',', '.') }}
                    </td>
                    <td style="font-size: 9px; color: #475569;">
                        {{ $corr->reason }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px;">Tidak ada riwayat koreksi transaksi pada periode audit ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection

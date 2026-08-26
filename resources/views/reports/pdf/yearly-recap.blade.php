@extends('reports.pdf.layout')

@section('title', 'Rekapitulasi Tahunan Keuangan BUMDes')

@section('report_name', 'Laporan Rekapitulasi Tahunan')

@section('report_meta')
    @if($selectedUnit)
        Unit Usaha: {{ $selectedUnit->name }}
    @else
        Unit Usaha: Semua Unit
    @endif
@endsection

@section('main_content')
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25%; text-align: center;">Tahun Buku</th>
                <th style="width: 25%; text-align: right;">Total Pemasukan</th>
                <th style="width: 25%; text-align: right;">Total Pengeluaran</th>
                <th style="width: 25%; text-align: right;">Selisih (Surplus / Defisit)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($recap as $item)
                <tr>
                    <td class="text-center font-bold">{{ $item['year'] }}</td>
                    <td class="text-right text-emerald">Rp{{ number_format($item['income'], 0, ',', '.') }}</td>
                    <td class="text-right text-red">Rp{{ number_format($item['expense'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold @if($item['surplus'] > 0) text-emerald @elseif($item['surplus'] < 0) text-red @endif">
                        Rp{{ number_format($item['surplus'], 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center" style="padding: 20px;">Belum ada data transaksi tahunan tercatat.</td>
                </tr>
            @endforelse
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td class="text-center">TOTAL AKUMULASI</td>
                <td class="text-right text-emerald">Rp{{ number_format($grandTotalIncome, 0, ',', '.') }}</td>
                <td class="text-right text-red">Rp{{ number_format($grandTotalExpense, 0, ',', '.') }}</td>
                <td class="text-right @if(($grandTotalIncome - $grandTotalExpense) > 0) text-emerald @elseif(($grandTotalIncome - $grandTotalExpense) < 0) text-red @endif">
                    Rp{{ number_format($grandTotalIncome - $grandTotalExpense, 0, ',', '.') }}
                </td>
            </tr>
        </tbody>
    </table>
@endsection

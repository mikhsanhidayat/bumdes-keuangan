@extends('reports.pdf.layout')

@section('title', 'Rekapitulasi Bulanan Keuangan BUMDes')

@section('report_name', 'Laporan Rekapitulasi Bulanan')

@section('report_meta')
    Tahun Buku: {{ $year }}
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
                <th style="width: 10%; text-align: center;">No</th>
                <th style="width: 30%;">Bulan</th>
                <th style="width: 20%; text-align: right;">Total Pemasukan</th>
                <th style="width: 20%; text-align: right;">Total Pengeluaran</th>
                <th style="width: 20%; text-align: right;">Selisih (Surplus / Defisit)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($recap as $item)
                <tr>
                    <td class="text-center">{{ $item['num'] }}</td>
                    <td class="font-bold">{{ $item['name'] }}</td>
                    <td class="text-right text-emerald">Rp{{ number_format($item['income'], 0, ',', '.') }}</td>
                    <td class="text-right text-red">Rp{{ number_format($item['expense'], 0, ',', '.') }}</td>
                    <td class="text-right font-bold @if($item['surplus'] > 0) text-emerald @elseif($item['surplus'] < 0) text-red @endif">
                        Rp{{ number_format($item['surplus'], 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td colspan="2" class="text-center">TOTAL KESELURUHAN</td>
                <td class="text-right text-emerald">Rp{{ number_format($totalIncome, 0, ',', '.') }}</td>
                <td class="text-right text-red">Rp{{ number_format($totalExpense, 0, ',', '.') }}</td>
                <td class="text-right @if(($totalIncome - $totalExpense) > 0) text-emerald @elseif(($totalIncome - $totalExpense) < 0) text-red @endif">
                    Rp{{ number_format($totalIncome - $totalExpense, 0, ',', '.') }}
                </td>
            </tr>
        </tbody>
    </table>
@endsection

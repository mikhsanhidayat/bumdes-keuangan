@extends('reports.pdf.layout')

@section('title', 'Laporan Laba Rugi BUMDes')

@section('report_name', 'Laporan Laba Rugi Sederhana')

@section('report_meta')
    Periode: {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
    @if($selectedUnit)
        | Unit Usaha: {{ $selectedUnit->name }}
    @else
        | Unit Usaha: Semua Unit
    @endif
@endsection

@section('main_content')
    <!-- A. PENDAPATAN -->
    <h4 style="font-size: 11px; font-weight: bold; margin: 15px 0 5px 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; color: #047857;">I. PENDAPATAN OPERASIONAL</h4>
    <table class="data-table" style="margin-bottom: 15px;">
        <thead>
            <tr>
                <th style="width: 70%;">Kategori Pendapatan</th>
                <th style="width: 30%; text-align: right;">Jumlah Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($incomes as $inc)
                <tr>
                    <td>{{ $inc->category_name }}</td>
                    <td class="text-right">Rp{{ number_format($inc->total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="text-center text-muted" style="padding: 10px;">Tidak ada pendapatan operasional tercatat pada periode ini.</td>
                </tr>
            @endforelse
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td>TOTAL PENDAPATAN OPERASIONAL</td>
                <td class="text-right text-emerald">Rp{{ number_format($totalIncome, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- B. BEBAN OPERASIONAL -->
    <h4 style="font-size: 11px; font-weight: bold; margin: 20px 0 5px 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; color: #dc2626;">II. BEBAN OPERASIONAL</h4>
    <table class="data-table" style="margin-bottom: 25px;">
        <thead>
            <tr>
                <th style="width: 70%;">Kategori Beban / Biaya</th>
                <th style="width: 30%; text-align: right;">Jumlah Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($expenses as $exp)
                <tr>
                    <td>{{ $exp->category_name }}</td>
                    <td class="text-right">Rp{{ number_format($exp->total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="text-center text-muted" style="padding: 10px;">Tidak ada beban operasional tercatat pada periode ini.</td>
                </tr>
            @endforelse
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td>TOTAL BEBAN OPERASIONAL</td>
                <td class="text-right text-red">Rp{{ number_format($totalExpense, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- C. LABA RUGI OPERASIONAL BERJALAN -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 12px; font-weight: bold;">
        <tr style="background-color: #e2e8f0; color: #1e293b;">
            <td style="padding: 12px 15px; border: 1px solid #cbd5e1;">III. ESTIMASI LABA / RUGI BERJALAN NETTO</td>
            <td style="padding: 12px 15px; border: 1px solid #cbd5e1; text-align: right;" class="@if($netProfit >= 0) text-emerald @else text-red @endif">
                Rp{{ number_format($netProfit, 0, ',', '.') }}
            </td>
        </tr>
    </table>
@endsection

@extends('reports.pdf.layout')

@section('title', 'Laporan Arus Kas BUMDes')

@section('report_name', 'Laporan Arus Kas')

@section('report_meta')
    Periode: {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
    @if($selectedUnit)
        | Unit Usaha: {{ $selectedUnit->name }}
    @else
        | Unit Usaha: Semua Unit
    @endif
@endsection

@section('main_content')
    <table class="data-table" style="width: 100%; margin-bottom: 25px;">
        <thead>
            <tr>
                <th style="width: 50%;">Aktivitas dan Kategori Transaksi</th>
                <th style="width: 25%; text-align: right;">Nominal</th>
                <th style="width: 25%; text-align: right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <!-- SALDO AWAL -->
            <tr style="background-color: #f8fafc; font-weight: bold; border-bottom: 2px solid #cbd5e1;">
                <td>SALDO AWAL KAS</td>
                <td></td>
                <td class="text-right">Rp{{ number_format($startingCash, 0, ',', '.') }}</td>
            </tr>

            <!-- I. OPERASIONAL -->
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="3" style="color: #047857;">I. ARUS KAS DARI AKTIVITAS OPERASIONAL</td>
            </tr>
            <tr style="font-weight: bold; font-style: italic;">
                <td colspan="3" style="padding-left: 15px; color: #047857; font-size: 10px;">Penerimaan Kas Operasional:</td>
            </tr>
            @forelse ($operatingInflows as $inflow)
                <tr>
                    <td style="padding-left: 25px;">{{ $inflow->category_name }} ({{ $inflow->category_code }})</td>
                    <td class="text-right">Rp{{ number_format($inflow->total, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td style="padding-left: 25px; font-style: italic; color: #64748b;" colspan="2">Tidak ada penerimaan operasional</td>
                    <td></td>
                </tr>
            @endforelse
            <tr style="font-weight: bold; font-size: 10px;">
                <td style="padding-left: 15px;">Total Penerimaan Kas Operasional</td>
                <td class="text-right" style="border-top: 1px dashed #cbd5e1;">Rp{{ number_format($totalOperatingInflows, 0, ',', '.') }}</td>
                <td></td>
            </tr>

            <tr style="font-weight: bold; font-style: italic;">
                <td colspan="3" style="padding-left: 15px; color: #dc2626; font-size: 10px;">Pengeluaran Kas Operasional:</td>
            </tr>
            @forelse ($operatingOutflows as $outflow)
                <tr>
                    <td style="padding-left: 25px;">{{ $outflow->category_name }} ({{ $outflow->category_code }})</td>
                    <td class="text-right text-red">Rp{{ number_format($outflow->total, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td style="padding-left: 25px; font-style: italic; color: #64748b;" colspan="2">Tidak ada pengeluaran operasional</td>
                    <td></td>
                </tr>
            @endforelse
            <tr style="font-weight: bold; font-size: 10px;">
                <td style="padding-left: 15px;">Total Pengeluaran Kas Operasional</td>
                <td class="text-right text-red" style="border-top: 1px dashed #cbd5e1;">Rp{{ number_format($totalOperatingOutflows, 0, ',', '.') }}</td>
                <td></td>
            </tr>
            
            <tr style="background-color: #f8fafc; font-weight: bold; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                <td style="padding-left: 15px;">Arus Kas Bersih dari Aktivitas Operasional</td>
                <td></td>
                <td class="text-right @if($netOperatingCash >= 0) text-emerald @else text-red @endif">
                    Rp{{ number_format($netOperatingCash, 0, ',', '.') }}
                </td>
            </tr>

            <!-- II. INVESTASI -->
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="3" style="color: #047857;">II. ARUS KAS DARI AKTIVITAS INVESTASI</td>
            </tr>
            @if($investingInflows->count() > 0)
                <tr style="font-weight: bold; font-style: italic;">
                    <td colspan="3" style="padding-left: 15px; color: #047857; font-size: 10px;">Penerimaan Kas Investasi:</td>
                </tr>
                @foreach ($investingInflows as $inflow)
                    <tr>
                        <td style="padding-left: 25px;">{{ $inflow->category_name }} ({{ $inflow->category_code }})</td>
                        <td class="text-right">Rp{{ number_format($inflow->total, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                @endforeach
                <tr style="font-weight: bold; font-size: 10px;">
                    <td style="padding-left: 15px;">Total Penerimaan Kas Investasi</td>
                    <td class="text-right" style="border-top: 1px dashed #cbd5e1;">Rp{{ number_format($totalInvestingInflows, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            @endif

            <tr style="font-weight: bold; font-style: italic;">
                <td colspan="3" style="padding-left: 15px; color: #dc2626; font-size: 10px;">Pengeluaran Kas Investasi:</td>
            </tr>
            @forelse ($investingOutflows as $outflow)
                <tr>
                    <td style="padding-left: 25px;">{{ $outflow->category_name }} ({{ $outflow->category_code }})</td>
                    <td class="text-right text-red">Rp{{ number_format($outflow->total, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td style="padding-left: 25px; font-style: italic; color: #64748b;" colspan="2">Tidak ada pengeluaran investasi (pembelian aset tetap)</td>
                    <td></td>
                </tr>
            @endforelse
            <tr style="font-weight: bold; font-size: 10px;">
                <td style="padding-left: 15px;">Total Pengeluaran Kas Investasi</td>
                <td class="text-right text-red" style="border-top: 1px dashed #cbd5e1;">Rp{{ number_format($totalInvestingOutflows, 0, ',', '.') }}</td>
                <td></td>
            </tr>

            <tr style="background-color: #f8fafc; font-weight: bold; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                <td style="padding-left: 15px;">Arus Kas Bersih dari Aktivitas Investasi</td>
                <td></td>
                <td class="text-right @if($netInvestingCash >= 0) text-emerald @else text-red @endif">
                    Rp{{ number_format($netInvestingCash, 0, ',', '.') }}
                </td>
            </tr>

            <!-- III. PENDANAAN -->
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="3" style="color: #047857;">III. ARUS KAS DARI AKTIVITAS PENDANAAN</td>
            </tr>
            <tr style="font-weight: bold; font-style: italic;">
                <td colspan="3" style="padding-left: 15px; color: #047857; font-size: 10px;">Penerimaan Kas Pendanaan:</td>
            </tr>
            @forelse ($financingInflows as $inflow)
                <tr>
                    <td style="padding-left: 25px;">{{ $inflow->category_name }} ({{ $inflow->category_code }})</td>
                    <td class="text-right">Rp{{ number_format($inflow->total, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td style="padding-left: 25px; font-style: italic; color: #64748b;" colspan="2">Tidak ada penerimaan pendanaan</td>
                    <td></td>
                </tr>
            @endforelse
            <tr style="font-weight: bold; font-size: 10px;">
                <td style="padding-left: 15px;">Total Penerimaan Kas Pendanaan</td>
                <td class="text-right" style="border-top: 1px dashed #cbd5e1;">Rp{{ number_format($totalFinancingInflows, 0, ',', '.') }}</td>
                <td></td>
            </tr>

            <tr style="font-weight: bold; font-style: italic;">
                <td colspan="3" style="padding-left: 15px; color: #dc2626; font-size: 10px;">Pengeluaran Kas Pendanaan:</td>
            </tr>
            @forelse ($financingOutflows as $outflow)
                <tr>
                    <td style="padding-left: 25px;">{{ $outflow->category_name }} ({{ $outflow->category_code }})</td>
                    <td class="text-right text-red">Rp{{ number_format($outflow->total, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            @empty
                <tr>
                    <td style="padding-left: 25px; font-style: italic; color: #64748b;" colspan="2">Tidak ada pengeluaran pendanaan (pembayaran utang)</td>
                    <td></td>
                </tr>
            @endforelse
            <tr style="font-weight: bold; font-size: 10px;">
                <td style="padding-left: 15px;">Total Pengeluaran Kas Pendanaan</td>
                <td class="text-right text-red" style="border-top: 1px dashed #cbd5e1;">Rp{{ number_format($totalFinancingOutflows, 0, ',', '.') }}</td>
                <td></td>
            </tr>

            <tr style="background-color: #f8fafc; font-weight: bold; border-top: 1px solid #cbd5e1; border-bottom: 2px solid #cbd5e1;">
                <td style="padding-left: 15px;">Arus Kas Bersih dari Aktivitas Pendanaan</td>
                <td></td>
                <td class="text-right @if($netFinancingCash >= 0) text-emerald @else text-red @endif">
                    Rp{{ number_format($netFinancingCash, 0, ',', '.') }}
                </td>
            </tr>

            <!-- REKAPITULASI -->
            <tr style="background-color: #e2e8f0; font-weight: bold; font-size: 11px;">
                <td>KENAIKAN / (PENURUNAN) BERSIH KAS</td>
                <td></td>
                <td class="text-right @if($netIncreaseDecrease >= 0) text-emerald @else text-red @endif">
                    Rp{{ number_format($netIncreaseDecrease, 0, ',', '.') }}
                </td>
            </tr>
            <tr style="background-color: #047857; color: white; font-weight: bold; font-size: 12px; border: 1px solid #047857;">
                <td>SALDO AKHIR KAS</td>
                <td></td>
                <td class="text-right">Rp{{ number_format($endingCash, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
@endsection

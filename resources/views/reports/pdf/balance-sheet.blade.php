@extends('reports.pdf.layout')

@section('title', 'Laporan Neraca Keuangan BUMDes')

@section('report_name', 'Laporan Neraca Sederhana')

@section('report_meta')
    Posisi Laporan Per Tanggal (As of Date): {{ \Carbon\Carbon::parse($asOfDate)->format('d M Y') }}
    | Tahun Buku: {{ $fiscalYear->year ?? '-' }}
@endsection

@section('main_content')
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 25px; vertical-align: top;">
        <tr>
            <!-- Left Side: AKTIVA -->
            <td style="width: 48%; padding: 0; vertical-align: top; border: none !important;">
                <h4 style="font-size: 11px; font-weight: bold; margin: 0 0 5px 0; border-bottom: 2px solid #047857; padding-bottom: 4px; color: #047857;">I. AKTIVA (ASET BUMDES)</h4>
                <table class="data-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 60%;">Komponen Aset</th>
                            <th style="width: 40%; text-align: right;">Jumlah Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Kas Bersama (Running)</td>
                            <td class="text-right">Rp{{ number_format($cashBalance, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Persediaan Barang</td>
                            <td class="text-right">Rp{{ number_format($inventory, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Piutang &amp; Aset Non-Kas Lain</td>
                            <td class="text-right">Rp{{ number_format($otherAssets, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Aset Tetap Fisik (Aktif)</td>
                            <td class="text-right">Rp{{ number_format($fixedAssets, 0, ',', '.') }}</td>
                        </tr>
                        <tr style="background-color: #f8fafc; font-weight: bold; border-top: 2px solid #cbd5e1;">
                            <td>TOTAL AKTIVA</td>
                            <td class="text-right text-emerald">Rp{{ number_format($totalAktiva, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>

            <!-- Spacer column -->
            <td style="width: 4%; border: none !important;"></td>

            <!-- Right Side: PASIVA -->
            <td style="width: 48%; padding: 0; vertical-align: top; border: none !important;">
                <h4 style="font-size: 11px; font-weight: bold; margin: 0 0 5px 0; border-bottom: 2px solid #1e3a8a; padding-bottom: 4px; color: #1e3a8a;">II. PASIVA (LIABILITAS &amp; MODAL)</h4>
                <table class="data-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 60%;">Komponen Kewajiban &amp; Modal</th>
                            <th style="width: 40%; text-align: right;">Jumlah Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Kewajiban / Utang</td>
                            <td class="text-right">Rp{{ number_format($liabilities, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Modal Awal BUMDes</td>
                            <td class="text-right">Rp{{ number_format($initialCapital, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Modal Penyertaan Tambahan</td>
                            <td class="text-right">Rp{{ number_format($additionalCapital, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Laba Ditahan (Tahun Lalu)</td>
                            <td class="text-right">Rp{{ number_format($retainedEarnings, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Laba Rugi Berjalan (Tahun Ini)</td>
                            <td class="text-right">Rp{{ number_format($currentProfit, 0, ',', '.') }}</td>
                        </tr>
                        <tr style="background-color: #f8fafc; font-weight: bold; border-top: 2px solid #cbd5e1;">
                            <td>TOTAL PASIVA</td>
                            <td class="text-right text-emerald">Rp{{ number_format($totalPasiva, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <!-- Keseimbangan status -->
    <div style="padding: 10px 15px; border-radius: 6px; text-align: center; font-size: 11px; font-weight: bold; margin-bottom: 25px; border: 1px solid @if($discrepancy < 0.01) #a7f3d0; background-color: #ecfdf5; color: #047857; @else #fca5a5; background-color: #fef2f2; color: #b91c1c; @endif">
        @if($discrepancy < 0.01)
            STATUS NERACA: SEIMBANG (BALANCED)
        @else
            STATUS NERACA: TIDAK SEIMBANG! SELISIH SEBESAR Rp{{ number_format($discrepancy, 0, ',', '.') }}
        @endif
    </div>
@endsection

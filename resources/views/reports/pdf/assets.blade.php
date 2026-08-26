@extends('reports.pdf.layout')

@section('title', 'Laporan Aset Tetap Fisik BUMDes')

@section('report_name', 'Daftar Inventaris Aset Tetap')

@section('report_meta')
    Filter:
    @if($assetGroup)
        Golongan: {{ ucfirst(str_replace('_', ' ', $assetGroup)) }}
    @else
        Golongan: Semua Golongan
    @endif
    |
    @if($condition)
        Kondisi: {{ ucfirst(str_replace('_', ' ', $condition)) }}
    @else
        Kondisi: Semua Kondisi
    @endif
    |
    @if($status)
        Status: {{ $status === 'active' ? 'Aktif' : 'Dilepas/Dijual' }}
    @else
        Status: Semua Status
    @endif
@endsection

@section('main_content')
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 12%;">Kode Seri Aset</th>
                <th style="width: 25%;">Nama Aset &amp; Spesifikasi</th>
                <th style="width: 15%;">Golongan Aset</th>
                <th style="width: 15%;">Unit Penanggung Jawab</th>
                <th style="width: 10%;">Tgl Perolehan</th>
                <th style="width: 8%;">Jml / Satuan</th>
                <th style="width: 10%;">Kondisi</th>
                <th style="width: 15%; text-align: right;">Nilai Perolehan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($assets as $asset)
                <tr>
                    <td class="font-bold text-emerald">{{ $asset->code }}</td>
                    <td>
                        <div><strong>{{ $asset->name }}</strong></div>
                        <div style="font-size: 8px; color: #64748b;">{{ $asset->description }}</div>
                    </td>
                    <td>
                        @php
                            $groupName = match($asset->asset_group) {
                                'mesin_peralatan' => 'Mesin & Peralatan',
                                'tanah' => 'Tanah',
                                'bangunan' => 'Bangunan',
                                'kendaraan' => 'Kendaraan',
                                'persediaan' => 'Persediaan',
                                default => 'Lainnya'
                            };
                        @endphp
                        {{ $groupName }}
                    </td>
                    <td>{{ $asset->businessUnit->name }}</td>
                    <td>{{ \Carbon\Carbon::parse($asset->acquisition_date)->format('d M Y') }}</td>
                    <td>{{ $asset->quantity }} {{ $asset->unit }}</td>
                    <td class="font-bold">
                        @if($asset->condition === 'baik')
                            <span class="text-emerald">Baik</span>
                        @elseif($asset->condition === 'rusak_ringan')
                            <span style="color: #ea580c;">Rusak Ringan</span>
                        @else
                            <span class="text-red">Rusak Berat</span>
                        @endif
                    </td>
                    <td class="text-right font-bold">
                        Rp{{ number_format($asset->acquisition_value, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px;">Tidak ada data aset terdaftar sesuai filter.</td>
                </tr>
            @endforelse
            <tr style="background-color: #f8fafc; font-weight: bold; font-size: 11px;">
                <td colspan="7" class="text-center">TOTAL NILAI INVESTASI ASET</td>
                <td class="text-right text-emerald">Rp{{ number_format($totalValue, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
@endsection

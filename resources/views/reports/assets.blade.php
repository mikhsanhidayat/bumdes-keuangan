@extends('layouts.app', ['title' => 'Laporan Aset BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Laporan Keuangan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Daftar Aset</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Daftar Inventaris Aset Tetap</h1>
            <p class="text-sm text-brand-muted">Rincian nilai aset tetap yang dimiliki oleh BUMDes beserta unit usaha penanggung jawab</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ request()->fullUrlWithQuery(['format' => 'pdf']) }}"
                class="inline-flex items-center px-4 py-2 border border-gray-200 text-brand-muted hover:text-brand-danger hover:border-brand-danger bg-white font-semibold rounded-xl text-xs transition-colors shadow-xs">
                <i data-lucide="file-text" class="w-4 h-4 mr-2"></i>
                <span>Unduh PDF</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['format' => 'excel']) }}"
                class="inline-flex items-center px-4 py-2 border border-gray-200 text-brand-muted hover:text-emerald-600 hover:border-emerald-600 bg-white font-semibold rounded-xl text-xs transition-colors shadow-xs">
                <i data-lucide="file-spreadsheet" class="w-4 h-4 mr-2"></i>
                <span>Unduh Excel</span>
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs">
        <form action="{{ route('reports.assets-list') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
            <div>
                <label for="asset_group" class="block text-xs font-semibold text-brand-text mb-1">Kelompok Aset</label>
                <select name="asset_group" id="asset_group" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Golongan</option>
                    <option value="mesin_peralatan" {{ $assetGroup === 'mesin_peralatan' ? 'selected' : '' }}>Mesin & Peralatan</option>
                    <option value="tanah" {{ $assetGroup === 'tanah' ? 'selected' : '' }}>Tanah</option>
                    <option value="bangunan" {{ $assetGroup === 'bangunan' ? 'selected' : '' }}>Bangunan</option>
                    <option value="kendaraan" {{ $assetGroup === 'kendaraan' ? 'selected' : '' }}>Kendaraan</option>
                    <option value="persediaan" {{ $assetGroup === 'persediaan' ? 'selected' : '' }}>Persediaan</option>
                    <option value="aset_lainnya" {{ $assetGroup === 'aset_lainnya' ? 'selected' : '' }}>Aset Lainnya</option>
                </select>
            </div>
            <div>
                <label for="condition" class="block text-xs font-semibold text-brand-text mb-1">Kondisi Aset</label>
                <select name="condition" id="condition" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Kondisi</option>
                    <option value="baik" {{ $condition === 'baik' ? 'selected' : '' }}>Baik</option>
                    <option value="rusak_ringan" {{ $condition === 'rusak_ringan' ? 'selected' : '' }}>Rusak Ringan</option>
                    <option value="rusak_berat" {{ $condition === 'rusak_berat' ? 'selected' : '' }}>Rusak Berat</option>
                </select>
            </div>
            <div>
                <label for="status" class="block text-xs font-semibold text-brand-text mb-1">Status Aset</label>
                <select name="status" id="status" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="released" {{ $status === 'released' ? 'selected' : '' }}>Dilepas / Dijual</option>
                </select>
            </div>
            <div class="flex space-x-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                    Filter
                </button>
                <a href="{{ route('reports.assets-list') }}" class="px-3 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors text-center flex items-center justify-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Report Table -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4">Kode Aset</th>
                        <th class="px-6 py-4">Nama Aset</th>
                        <th class="px-6 py-4">Golongan</th>
                        <th class="px-6 py-4">Unit Usaha</th>
                        <th class="px-6 py-4">Tgl Perolehan</th>
                        <th class="px-6 py-4">Kuantitas</th>
                        <th class="px-6 py-4">Kondisi</th>
                        <th class="px-6 py-4 text-right">Nilai Perolehan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($assets as $asset)
                        <tr class="hover:bg-brand-light/10 transition-colors">
                            <td class="px-6 py-4 font-bold text-brand-primary uppercase">{{ $asset->code }}</td>
                            <td class="px-6 py-4 space-y-0.5">
                                <div class="font-bold text-brand-text">{{ $asset->name }}</div>
                                <div class="text-xs text-brand-muted max-w-xs truncate" title="{{ $asset->description }}">{{ $asset->description }}</div>
                            </td>
                            <td class="px-6 py-4 font-medium text-brand-text">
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
                            <td class="px-6 py-4 font-semibold text-brand-text">{{ $asset->businessUnit->name }}</td>
                            <td class="px-6 py-4 text-brand-muted font-medium">
                                {{ \Carbon\Carbon::parse($asset->acquisition_date)->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 font-bold text-brand-text">{{ $asset->quantity }} {{ $asset->unit }}</td>
                            <td class="px-6 py-4">
                                @if ($asset->condition === 'baik')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-50 text-brand-primary">Baik</span>
                                @elseif ($asset->condition === 'rusak_ringan')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-orange-50 text-orange-600">Rusak Ringan</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-red-50 text-brand-danger">Rusak Berat</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-extrabold text-brand-text">
                                Rp{{ number_format($asset->acquisition_value, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="box" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Tidak ada aset fisik terdaftar sesuai filter.</p>
                            </td>
                        </tr>
                    @endforelse
                    <!-- Grand Total -->
                    <tr class="bg-brand-light/30 border-t border-gray-200 font-extrabold text-brand-text">
                        <td colspan="7" class="px-6 py-4 text-center">TOTAL NILAI INVESTASI ASET</td>
                        <td class="px-6 py-4 text-right text-brand-primary">Rp{{ number_format($totalValue, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

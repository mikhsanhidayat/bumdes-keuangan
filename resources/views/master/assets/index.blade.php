@extends('layouts.app', ['title' => 'Daftar Aset Fisik'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Master Data</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Daftar Aset</span>
</li>
@endsection

@section('content')
<div class="space-y-8" x-data="{ 
    addAssetOpen: false, 
    editAssetOpen: false, 
    acquisitionSource: 'saldo_awal',
    editAsset: { id: '', name: '', acquisition_date: '', acquisition_value: '', quantity: '', unit: '', asset_group: '', business_unit_id: '', condition: '', description: '', status: '' }
}">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Daftar Aset Fisik</h1>
            <p class="text-sm text-brand-muted">Inventarisasi dan pengelolaan nilai aset tetap milik BUMDes</p>
        </div>
        @role('super-admin')
            <div>
                <button @click="addAssetOpen = true"
                    class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Daftarkan Aset</span>
                </button>
            </div>
        @endrole
    </div>

    <!-- Warnings -->
    @if ($errors->any())
        <div class="p-4 bg-red-50 border-l-4 border-brand-danger rounded-r-xl text-brand-danger text-sm flex items-start space-x-3">
            <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
            <div>
                <span class="font-semibold">Terjadi Kesalahan!</span>
                <ul class="list-disc list-inside mt-1 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- Search and filter -->
    <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs">
        <form action="{{ route('assets.index') }}" method="GET" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-brand-muted">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}"
                    class="block w-full pl-10 pr-4 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary"
                    placeholder="Cari nama, kode, atau satuan aset...">
            </div>
            
            <div class="flex items-center space-x-3">
                <select name="asset_group" class="px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Golongan</option>
                    <option value="mesin_peralatan" {{ request('asset_group') === 'mesin_peralatan' ? 'selected' : '' }}>Mesin & Peralatan</option>
                    <option value="tanah" {{ request('asset_group') === 'tanah' ? 'selected' : '' }}>Tanah</option>
                    <option value="bangunan" {{ request('asset_group') === 'bangunan' ? 'selected' : '' }}>Bangunan</option>
                    <option value="kendaraan" {{ request('asset_group') === 'kendaraan' ? 'selected' : '' }}>Kendaraan</option>
                    <option value="persediaan" {{ request('asset_group') === 'persediaan' ? 'selected' : '' }}>Persediaan</option>
                    <option value="aset_lainnya" {{ request('asset_group') === 'aset_lainnya' ? 'selected' : '' }}>Aset Lainnya</option>
                </select>

                <select name="status" class="px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="released" {{ request('status') === 'released' ? 'selected' : '' }}>Dilepas / Dijual</option>
                </select>

                <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                    Filter
                </button>
                <a href="{{ route('assets.index') }}" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Assets Table -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4">Kode Aset</th>
                        <th class="px-6 py-4">Nama Aset & Golongan</th>
                        <th class="px-6 py-4">Unit Usaha</th>
                        <th class="px-6 py-4">Tgl Perolehan</th>
                        <th class="px-6 py-4">Jml / Satuan</th>
                        <th class="px-6 py-4">Kondisi</th>
                        <th class="px-6 py-4 text-right">Nilai Perolehan</th>
                        <th class="px-6 py-4">Status</th>
                        @role('super-admin')
                            <th class="px-6 py-4 text-right">Aksi</th>
                        @endrole
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse ($assets as $asset)
                        <tr class="hover:bg-brand-light/20 transition-colors">
                            <td class="px-6 py-4 font-bold text-brand-primary uppercase">
                                {{ $asset->code }}
                            </td>
                            <td class="px-6 py-4 space-y-0.5">
                                <div class="font-semibold text-brand-text">{{ $asset->name }}</div>
                                <div class="text-[10px] text-brand-muted font-bold capitalize">
                                    @php
                                        $groupText = match($asset->asset_group) {
                                            'mesin_peralatan' => 'Mesin & Peralatan',
                                            'tanah' => 'Tanah',
                                            'bangunan' => 'Bangunan',
                                            'kendaraan' => 'Kendaraan',
                                            'persediaan' => 'Persediaan',
                                            'aset_lainnya' => 'Aset Lainnya',
                                            default => $asset->asset_group
                                        };
                                    @endphp
                                    {{ $groupText }}
                                </div>
                            </td>
                            <td class="px-6 py-4 font-medium text-brand-text">
                                {{ $asset->businessUnit->name }}
                            </td>
                            <td class="px-6 py-4 text-brand-muted font-medium">
                                {{ \Carbon\Carbon::parse($asset->acquisition_date)->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 font-semibold text-brand-text">
                                {{ $asset->quantity }} {{ $asset->unit }}
                            </td>
                            <td class="px-6 py-4">
                                @if ($asset->condition === 'baik')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-50 text-brand-primary">
                                        Baik
                                    </span>
                                @elseif ($asset->condition === 'rusak_ringan')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-orange-50 text-orange-600">
                                        Rusak Ringan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-red-50 text-brand-danger">
                                        Rusak Berat
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-extrabold text-brand-text">
                                Rp{{ number_format($asset->acquisition_value, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-4">
                                @if ($asset->status === 'active')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border border-emerald-100 bg-emerald-50 text-brand-primary rounded-full">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border border-gray-200 bg-gray-50 text-brand-muted rounded-full">
                                        Dilepas / Dijual
                                    </span>
                                @endif
                            </td>
                            @role('super-admin')
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end space-x-2">
                                        <!-- Edit Button -->
                                        <button @click="
                                            editAsset = { 
                                                id: '{{ $asset->id }}', 
                                                name: '{{ addslashes($asset->name) }}', 
                                                acquisition_date: '{{ $asset->acquisition_date }}', 
                                                acquisition_value: '{{ $asset->acquisition_value }}', 
                                                quantity: '{{ $asset->quantity }}', 
                                                unit: '{{ $asset->unit }}', 
                                                asset_group: '{{ $asset->asset_group }}', 
                                                business_unit_id: '{{ $asset->business_unit_id }}', 
                                                condition: '{{ $asset->condition }}', 
                                                description: '{{ addslashes($asset->description) }}', 
                                                status: '{{ $asset->status }}'
                                            };
                                            editAssetOpen = true;
                                        " class="p-1.5 hover:bg-brand-light rounded-lg text-brand-muted hover:text-brand-primary transition-all" title="Edit Aset">
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                                        </button>

                                        <!-- Delete Button -->
                                        <form action="{{ route('assets.destroy', $asset->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus aset {{ $asset->name }} secara permanen?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 hover:bg-brand-light rounded-lg text-brand-muted hover:text-brand-danger transition-all" title="Hapus Aset">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endrole
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="box" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Tidak Ada Data Aset Fisik</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination Links -->
        @if ($assets->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-brand-light/20">
                {{ $assets->links() }}
            </div>
        @endif
    </div>

    @role('super-admin')
        <!-- MODAL 1: TAMBAH ASET -->
        <div x-show="addAssetOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="addAssetOpen = false"></div>

            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-xl max-w-md w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
                <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-bold text-brand-text">Daftarkan Aset Fisik</h3>
                    <button @click="addAssetOpen = false" class="text-brand-muted hover:text-brand-text">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form action="{{ route('assets.store') }}" method="POST" class="p-6 space-y-4 text-left">
                    @csrf
                    <div>
                        <label for="new_name" class="block text-xs font-semibold text-brand-text mb-1">Nama Aset / Inventaris <span class="text-brand-danger">*</span></label>
                        <input type="text" name="name" id="new_name" required value="{{ old('name') }}"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                            placeholder="Contoh: Laptop Kantor Lenovo K14">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="new_acquisition_date" class="block text-xs font-semibold text-brand-text mb-1">Tanggal Perolehan <span class="text-brand-danger">*</span></label>
                            <input type="date" name="acquisition_date" id="new_acquisition_date" required value="{{ old('acquisition_date', date('Y-m-d')) }}"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                        </div>
                        <div>
                            <label for="new_business_unit_id" class="block text-xs font-semibold text-brand-text mb-1">Unit Usaha Penanggung Jawab <span class="text-brand-danger">*</span></label>
                            <select name="business_unit_id" id="new_business_unit_id" required class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                                <option value="">-- Pilih Unit --</option>
                                @foreach ($businessUnits as $bu)
                                    <option value="{{ $bu->id }}" {{ old('business_unit_id') == $bu->id ? 'selected' : '' }}>{{ $bu->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="new_asset_group" class="block text-xs font-semibold text-brand-text mb-1">Golongan Aset <span class="text-brand-danger">*</span></label>
                            <select name="asset_group" id="new_asset_group" required class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                                <option value="mesin_peralatan">Mesin & Peralatan</option>
                                <option value="tanah">Tanah</option>
                                <option value="bangunan">Bangunan</option>
                                <option value="kendaraan">Kendaraan</option>
                                <option value="persediaan">Persediaan</option>
                                <option value="aset_lainnya">Aset Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label for="new_condition" class="block text-xs font-semibold text-brand-text mb-1">Kondisi Aset <span class="text-brand-danger">*</span></label>
                            <select name="condition" id="new_condition" required class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                                <option value="baik">Baik</option>
                                <option value="rusak_ringan">Rusak Ringan</option>
                                <option value="rusak_berat">Rusak Berat</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label for="new_acquisition_value" class="block text-xs font-semibold text-brand-text mb-1">Harga Perolehan <span class="text-brand-danger">*</span></label>
                            <input type="number" name="acquisition_value" id="new_acquisition_value" required min="0" step="any" value="{{ old('acquisition_value') }}"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary font-semibold"
                                placeholder="Rp">
                        </div>
                        <div>
                            <label for="new_quantity" class="block text-xs font-semibold text-brand-text mb-1">Jumlah <span class="text-brand-danger">*</span></label>
                            <input type="number" name="quantity" id="new_quantity" required min="1" value="1"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                        </div>
                    </div>

                    <div>
                        <label for="new_unit" class="block text-xs font-semibold text-brand-text mb-1">Satuan Barang <span class="text-brand-danger">*</span></label>
                        <input type="text" name="unit" id="new_unit" required value="Unit"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                            placeholder="Contoh: Unit, Buah, Set">
                    </div>

                    <!-- Sumber Perolehan Aset -->
                    <div>
                        <label for="new_acquisition_source" class="block text-xs font-semibold text-brand-text mb-1">Sumber Perolehan Aset <span class="text-brand-danger">*</span></label>
                        <select name="acquisition_source" id="new_acquisition_source" required x-model="acquisitionSource"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            <option value="saldo_awal">Saldo Awal / Aset Bawaan (Sebelum 2026)</option>
                            <option value="cash">Pembelian Tunai (Kas BUMDes)</option>
                            <option value="grant">Hibah / Penyertaan Modal Desa</option>
                        </select>
                    </div>

                    <!-- Kategori Pemasukan Modal (Hanya muncul jika Hibah) -->
                    <div x-show="acquisitionSource === 'grant'" x-transition class="space-y-1">
                        <label for="new_capital_category_id" class="block text-xs font-semibold text-brand-text mb-1">Kategori Pemasukan Modal <span class="text-brand-danger">*</span></label>
                        <select name="capital_category_id" id="new_capital_category_id" :required="acquisitionSource === 'grant'"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            <option value="">-- Pilih Kategori Pemasukan --</option>
                            @foreach ($capitalCategories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->code }} - {{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Kategori Pengeluaran Aset (Muncul jika Beli Tunai atau Hibah) -->
                    <div x-show="acquisitionSource === 'cash' || acquisitionSource === 'grant'" x-transition class="space-y-1">
                        <label for="new_expense_category_id" class="block text-xs font-semibold text-brand-text mb-1">Kategori Pengeluaran Aset <span class="text-brand-danger">*</span></label>
                        <select name="expense_category_id" id="new_expense_category_id" :required="acquisitionSource === 'cash' || acquisitionSource === 'grant'"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            <option value="">-- Pilih Kategori Pengeluaran --</option>
                            @foreach ($assetCategories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->code }} - {{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="new_description" class="block text-xs font-semibold text-brand-text mb-1">Keterangan / Spesifikasi</label>
                        <textarea name="description" id="new_description" rows="3"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                            placeholder="Tulis spesifikasi atau catatan tambahan aset..."></textarea>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                        <button type="button" @click="addAssetOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: EDIT ASET -->
        <div x-show="editAssetOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="editAssetOpen = false"></div>

            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-xl max-w-md w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
                <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-bold text-brand-text">Ubah Data Aset Fisik</h3>
                    <button @click="editAssetOpen = false" class="text-brand-muted hover:text-brand-text">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form :action="'{{ url('assets') }}' + '/' + editAsset.id" method="POST" class="p-6 space-y-4 text-left">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="edit_name" class="block text-xs font-semibold text-brand-text mb-1">Nama Aset / Inventaris <span class="text-brand-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" required x-model="editAsset.name"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="edit_acquisition_date" class="block text-xs font-semibold text-brand-text mb-1">Tanggal Perolehan <span class="text-brand-danger">*</span></label>
                            <input type="date" name="acquisition_date" id="edit_acquisition_date" required x-model="editAsset.acquisition_date"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                        </div>
                        <div>
                            <label for="edit_business_unit_id" class="block text-xs font-semibold text-brand-text mb-1">Unit Usaha Penanggung Jawab <span class="text-brand-danger">*</span></label>
                            <select name="business_unit_id" id="edit_business_unit_id" required x-model="editAsset.business_unit_id"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                                @foreach ($businessUnits as $bu)
                                    <option value="{{ $bu->id }}">{{ $bu->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="edit_asset_group" class="block text-xs font-semibold text-brand-text mb-1">Golongan Aset <span class="text-brand-danger">*</span></label>
                            <select name="asset_group" id="edit_asset_group" required x-model="editAsset.asset_group"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                                <option value="mesin_peralatan">Mesin & Peralatan</option>
                                <option value="tanah">Tanah</option>
                                <option value="bangunan">Bangunan</option>
                                <option value="kendaraan">Kendaraan</option>
                                <option value="persediaan">Persediaan</option>
                                <option value="aset_lainnya">Aset Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label for="edit_condition" class="block text-xs font-semibold text-brand-text mb-1">Kondisi Aset <span class="text-brand-danger">*</span></label>
                            <select name="condition" id="edit_condition" required x-model="editAsset.condition"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                                <option value="baik">Baik</option>
                                <option value="rusak_ringan">Rusak Ringan</option>
                                <option value="rusak_berat">Rusak Berat</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label for="edit_acquisition_value" class="block text-xs font-semibold text-brand-text mb-1">Harga Perolehan <span class="text-brand-danger">*</span></label>
                            <input type="number" name="acquisition_value" id="edit_acquisition_value" required min="0" step="any" x-model="editAsset.acquisition_value"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary font-semibold">
                        </div>
                        <div>
                            <label for="edit_quantity" class="block text-xs font-semibold text-brand-text mb-1">Jumlah <span class="text-brand-danger">*</span></label>
                            <input type="number" name="quantity" id="edit_quantity" required min="1" x-model="editAsset.quantity"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="edit_unit" class="block text-xs font-semibold text-brand-text mb-1">Satuan Barang <span class="text-brand-danger">*</span></label>
                            <input type="text" name="unit" id="edit_unit" required x-model="editAsset.unit"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                        </div>
                        <div>
                            <label for="edit_status" class="block text-xs font-semibold text-brand-text mb-1">Status Aset <span class="text-brand-danger">*</span></label>
                            <select name="status" id="edit_status" required x-model="editAsset.status"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                                <option value="active">Aktif (Digunakan)</option>
                                <option value="released">Dilepas / Dijual</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="edit_description" class="block text-xs font-semibold text-brand-text mb-1">Keterangan / Spesifikasi</label>
                        <textarea name="description" id="edit_description" rows="3" x-model="editAsset.description"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"></textarea>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                        <button type="button" @click="editAssetOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endrole
</div>
@endsection

@extends('layouts.app', ['title' => 'Unit Usaha'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Master Data</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Unit Usaha</span>
</li>
@endsection

@section('content')
<div class="space-y-8" x-data="{ 
    addUnitOpen: false, 
    editUnitOpen: false, 
    editUnit: { id: '', name: '', code: '', description: '', status: '' }
}">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Daftar Unit Usaha</h1>
            <p class="text-sm text-brand-muted">Kelola unit usaha yang bernaung di bawah BUMDes Anda</p>
        </div>
        @role('super-admin')
            <div>
                <button @click="addUnitOpen = true"
                    class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Unit Usaha</span>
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

    <!-- Business Units Table Grid -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4">Kode</th>
                        <th class="px-6 py-4">Nama Unit Usaha</th>
                        <th class="px-6 py-4">Keterangan / Deskripsi</th>
                        <th class="px-6 py-4">Status</th>
                        @role('super-admin')
                            <th class="px-6 py-4 text-right">Aksi</th>
                        @endrole
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse ($businessUnits as $bu)
                        <tr class="hover:bg-brand-light/20 transition-colors">
                            <td class="px-6 py-4 font-bold text-brand-primary uppercase">
                                {{ $bu->code ?? '-' }}
                            </td>
                            <td class="px-6 py-4 font-semibold text-brand-text">
                                {{ $bu->name }}
                            </td>
                            <td class="px-6 py-4 text-brand-muted text-xs max-w-xs truncate">
                                {{ $bu->description ?? '-' }}
                            </td>
                            <td class="px-6 py-4">
                                @if ($bu->status === 'active')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border border-emerald-100 bg-emerald-50 text-brand-primary rounded-full">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border border-gray-200 bg-gray-50 text-brand-muted rounded-full">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            @role('super-admin')
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end space-x-2">
                                        <!-- Edit Button -->
                                        <button @click="
                                            editUnit = { 
                                                id: '{{ $bu->id }}', 
                                                name: '{{ addslashes($bu->name) }}', 
                                                code: '{{ $bu->code }}', 
                                                description: '{{ addslashes($bu->description) }}', 
                                                status: '{{ $bu->status }}' 
                                            };
                                            editUnitOpen = true;
                                        " class="p-1.5 hover:bg-brand-light rounded-lg text-brand-muted hover:text-brand-primary transition-all" title="Edit Unit">
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                                        </button>

                                        <!-- Delete Button -->
                                        @if ($bu->is_used)
                                            <!-- Disabled Delete Button -->
                                            <span class="p-1.5 text-gray-300 cursor-not-allowed" title="Unit usaha tidak dapat dihapus karena sudah memiliki data transaksi/aset">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </span>
                                        @else
                                            <!-- Active Delete Button Form -->
                                            <form action="{{ route('business-units.destroy', $bu->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus unit usaha {{ $bu->name }} secara permanen?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 hover:bg-brand-light rounded-lg text-brand-muted hover:text-brand-danger transition-all" title="Hapus Unit">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endrole
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="store" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Tidak Ada Data Unit Usaha</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @role('super-admin')
        <!-- MODAL 1: TAMBAH UNIT USAHA -->
        <div x-show="addUnitOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="addUnitOpen = false"></div>

            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-xl max-w-md w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
                <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-bold text-brand-text">Tambah Unit Usaha</h3>
                    <button @click="addUnitOpen = false" class="text-brand-muted hover:text-brand-text">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form action="{{ route('business-units.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label for="new_name" class="block text-xs font-semibold text-brand-text mb-1">Nama Unit Usaha <span class="text-brand-danger">*</span></label>
                        <input type="text" name="name" id="new_name" required value="{{ old('name') }}"
                            class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                            placeholder="Contoh: Unit Perdagangan">
                    </div>
                    <div>
                        <label for="new_description" class="block text-xs font-semibold text-brand-text mb-1">Deskripsi / Keterangan</label>
                        <textarea name="description" id="new_description" rows="3"
                            class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                            placeholder="Deskripsi singkat unit usaha">{{ old('description') }}</textarea>
                    </div>
                    <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                        <button type="button" @click="addUnitOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: EDIT UNIT USAHA -->
        <div x-show="editUnitOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="editUnitOpen = false"></div>

            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-xl max-w-md w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
                <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-bold text-brand-text">Ubah Unit Usaha</h3>
                    <button @click="editUnitOpen = false" class="text-brand-muted hover:text-brand-text">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form :action="'{{ url('business-units') }}' + '/' + editUnit.id" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="edit_name" class="block text-xs font-semibold text-brand-text mb-1">Nama Unit Usaha <span class="text-brand-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" required x-model="editUnit.name"
                            class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                    </div>
                    <div>
                        <label for="edit_code" class="block text-xs font-semibold text-brand-text mb-1">Kode Unit (Otomatis Sistem)</label>
                        <input type="text" name="code" id="edit_code" x-model="editUnit.code" readonly
                            class="block w-full px-3 py-2.5 bg-gray-100 border border-gray-200 rounded-xl text-sm focus:outline-none cursor-not-allowed">
                    </div>
                    <div>
                        <label for="edit_description" class="block text-xs font-semibold text-brand-text mb-1">Deskripsi / Keterangan</label>
                        <textarea name="description" id="edit_description" rows="3" x-model="editUnit.description"
                            class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"></textarea>
                    </div>
                    <div>
                        <label for="edit_status" class="block text-xs font-semibold text-brand-text mb-1">Status</label>
                        <select name="status" id="edit_status" required x-model="editUnit.status" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                    <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                        <button type="button" @click="editUnitOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endrole
</div>
@endsection

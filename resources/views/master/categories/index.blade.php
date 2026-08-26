@extends('layouts.app', ['title' => 'Kategori Transaksi'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Master Data</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Kategori</span>
</li>
@endsection

@section('content')
<div class="space-y-8" x-data="{ 
    addCatOpen: false, 
    editCatOpen: false, 
    editCategory: { id: '', name: '', code: '', type: '', classification: '', description: '', status: '', is_used: false }
}">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Kategori Transaksi</h1>
            <p class="text-sm text-brand-muted">Kelola kategori pencatatan pemasukan dan pengeluaran keuangan BUMDes</p>
        </div>
        @role('super-admin')
            <div>
                <button @click="addCatOpen = true"
                    class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Kategori</span>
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

    <!-- Categories Table -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4">Kode</th>
                        <th class="px-6 py-4">Nama Kategori</th>
                        <th class="px-6 py-4">Jenis</th>
                        <th class="px-6 py-4">Klasifikasi Laporan</th>
                        <th class="px-6 py-4">Status</th>
                        @role('super-admin')
                            <th class="px-6 py-4 text-right">Aksi</th>
                        @endrole
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse ($categories as $cat)
                        <tr class="hover:bg-brand-light/20 transition-colors">
                            <td class="px-6 py-4 font-bold text-brand-muted uppercase">
                                {{ $cat->code ?? '-' }}
                            </td>
                            <td class="px-6 py-4 font-semibold text-brand-text flex items-center">
                                {{ $cat->name }}
                                @if ($cat->is_used)
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-orange-400 ml-1.5" title="Kategori terkunci karena sudah memiliki riwayat transaksi"></i>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if ($cat->type === 'income')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-50 text-brand-primary">
                                        Pemasukan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-red-50 text-brand-danger">
                                        Pengeluaran
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs font-medium text-brand-muted capitalize">
                                @php
                                    $classText = match($cat->classification) {
                                        'operational_expense' => 'Beban Operasional',
                                        'asset_acquisition' => 'Perolehan Aset',
                                        'capital_addition' => 'Tambahan Modal',
                                        'liability_addition' => 'Penerimaan Utang',
                                        'liability_reduction' => 'Pembayaran Utang',
                                        'other' => 'Lain-lain / Pendapatan',
                                        default => $cat->classification
                                    };
                                @endphp
                                {{ $classText }}
                            </td>
                            <td class="px-6 py-4">
                                @if ($cat->status === 'active')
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
                                            editCategory = { 
                                                id: '{{ $cat->id }}', 
                                                name: '{{ addslashes($cat->name) }}', 
                                                code: '{{ $cat->code }}', 
                                                type: '{{ $cat->type }}', 
                                                classification: '{{ $cat->classification }}', 
                                                description: '{{ addslashes($cat->description) }}', 
                                                status: '{{ $cat->status }}',
                                                is_used: {{ $cat->is_used ? 'true' : 'false' }}
                                            };
                                            editCatOpen = true;
                                        " class="p-1.5 hover:bg-brand-light rounded-lg text-brand-muted hover:text-brand-primary transition-all" title="Edit Kategori">
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                                        </button>

                                        <!-- Delete Button -->
                                        @if ($cat->is_used)
                                            <span class="p-1.5 text-gray-300 cursor-not-allowed" title="Kategori tidak dapat dihapus karena sudah memiliki riwayat transaksi">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </span>
                                        @else
                                            <form action="{{ route('categories.destroy', $cat->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori {{ $cat->name }} secara permanen?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 hover:bg-brand-light rounded-lg text-brand-muted hover:text-brand-danger transition-all" title="Hapus Kategori">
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
                            <td colspan="6" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="tags" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Tidak Ada Data Kategori</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @role('super-admin')
        <!-- MODAL 1: TAMBAH KATEGORI -->
        <div x-show="addCatOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="addCatOpen = false"></div>

            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-xl max-w-md w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
                <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-bold text-brand-text">Tambah Kategori</h3>
                    <button @click="addCatOpen = false" class="text-brand-muted hover:text-brand-text">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form action="{{ route('categories.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <div>
                        <label for="new_name" class="block text-xs font-semibold text-brand-text mb-1">Nama Kategori <span class="text-brand-danger">*</span></label>
                        <input type="text" name="name" id="new_name" required value="{{ old('name') }}"
                            class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                            placeholder="Contoh: Pendapatan Unit Mart">
                    </div>
                    <div>
                        <label for="new_type" class="block text-xs font-semibold text-brand-text mb-1">Jenis Transaksi <span class="text-brand-danger">*</span></label>
                        <select name="type" id="new_type" required class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            <option value="income">Pemasukan</option>
                            <option value="expense">Pengeluaran</option>
                        </select>
                    </div>
                    <div>
                        <label for="new_classification" class="block text-xs font-semibold text-brand-text mb-1">Klasifikasi Neraca/Laba-Rugi <span class="text-brand-danger">*</span></label>
                        <select name="classification" id="new_classification" required class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            <option value="other">Lain-lain / Pendapatan Usaha</option>
                            <option value="operational_expense">Beban Operasional (Laba Rugi)</option>
                            <option value="asset_acquisition">Perolehan Aset Tetap (Neraca)</option>
                            <option value="capital_addition">Tambahan Modal (Neraca)</option>
                            <option value="liability_addition">Penerimaan Utang / Pinjaman (Neraca)</option>
                            <option value="liability_reduction">Pembayaran Utang / Cicilan (Neraca)</option>
                        </select>
                    </div>
                    <div>
                        <label for="new_description" class="block text-xs font-semibold text-brand-text mb-1">Deskripsi</label>
                        <textarea name="description" id="new_description" rows="3"
                            class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                            placeholder="Deskripsi kategori transaksi">{{ old('description') }}</textarea>
                    </div>
                    <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                        <button type="button" @click="addCatOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: EDIT KATEGORI -->
        <div x-show="editCatOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="editCatOpen = false"></div>

            <!-- Modal Box -->
            <div class="bg-white rounded-2xl shadow-xl max-w-md w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
                <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-bold text-brand-text flex items-center">
                        <span x-text="editCategory.is_used ? 'Ubah Status Kategori' : 'Ubah Kategori'"></span>
                        <template x-if="editCategory.is_used">
                            <i data-lucide="lock" class="w-4 h-4 text-orange-400 ml-2" title="Kategori ini sudah digunakan dalam transaksi dan terkunci."></i>
                        </template>
                    </h3>
                    <button @click="editCatOpen = false" class="text-brand-muted hover:text-brand-text">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form :action="'{{ url('categories') }}' + '/' + editCategory.id" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <template x-if="editCategory.is_used">
                        <div class="p-3 bg-orange-50 border border-orange-100 rounded-xl text-xs text-orange-800 flex items-start space-x-2">
                            <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                            <span>Kategori ini sudah digunakan di data transaksi. Identitas utama (nama, kode, jenis, klasifikasi) tidak dapat diubah lagi untuk menjaga integritas pembukuan lama. Anda hanya dapat memperbarui deskripsi dan status keaktifan.</span>
                        </div>
                    </template>

                    <div>
                        <label for="edit_name" class="block text-xs font-semibold text-brand-text mb-1">Nama Kategori <span class="text-brand-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" required x-model="editCategory.name" :disabled="editCategory.is_used"
                            class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary disabled:bg-gray-100 disabled:text-brand-muted disabled:cursor-not-allowed">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="edit_code" class="block text-xs font-semibold text-brand-text mb-1">Kode Kategori (Otomatis Sistem)</label>
                            <input type="text" name="code" id="edit_code" x-model="editCategory.code" readonly
                                class="block w-full px-3 py-2.5 bg-gray-100 border border-gray-200 rounded-xl text-sm focus:outline-none cursor-not-allowed">
                        </div>
                        <div>
                            <label for="edit_type" class="block text-xs font-semibold text-brand-text mb-1">Jenis Transaksi <span class="text-brand-danger">*</span></label>
                            <select name="type" id="edit_type" required x-model="editCategory.type" :disabled="editCategory.is_used"
                                class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary disabled:bg-gray-100 disabled:text-brand-muted disabled:cursor-not-allowed">
                                <option value="income">Pemasukan</option>
                                <option value="expense">Pengeluaran</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="edit_classification" class="block text-xs font-semibold text-brand-text mb-1">Klasifikasi Laporan <span class="text-brand-danger">*</span></label>
                        <select name="classification" id="edit_classification" required x-model="editCategory.classification" :disabled="editCategory.is_used"
                            class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary disabled:bg-gray-100 disabled:text-brand-muted disabled:cursor-not-allowed">
                            <option value="other">Lain-lain / Pendapatan Usaha</option>
                            <option value="operational_expense">Beban Operasional (Laba Rugi)</option>
                            <option value="asset_acquisition">Perolehan Aset Tetap (Neraca)</option>
                            <option value="capital_addition">Tambahan Modal (Neraca)</option>
                            <option value="liability_addition">Penerimaan Utang / Pinjaman (Neraca)</option>
                            <option value="liability_reduction">Pembayaran Utang / Cicilan (Neraca)</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit_description" class="block text-xs font-semibold text-brand-text mb-1">Deskripsi</label>
                        <textarea name="description" id="edit_description" rows="3" x-model="editCategory.description"
                            class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"></textarea>
                    </div>
                    <div>
                        <label for="edit_status" class="block text-xs font-semibold text-brand-text mb-1">Status</label>
                        <select name="status" id="edit_status" required x-model="editCategory.status" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                    <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                        <button type="button" @click="editCatOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endrole
</div>
@endsection

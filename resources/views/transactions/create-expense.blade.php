@extends('layouts.app', ['title' => 'Catat Pengeluaran'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <a href="{{ route('transactions.index') }}" class="hover:text-brand-primary">Transaksi</a>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Catat Pengeluaran</span>
</li>
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-brand-text">Catat Pengeluaran Baru</h1>
        <p class="text-sm text-brand-muted">Masukkan rincian pengeluaran kas bersama BUMDes</p>
    </div>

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

    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <form action="{{ route('transactions.store-expense') }}" method="POST" enctype="multipart/form-data" class="p-8 space-y-6">
            @csrf
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Tanggal -->
                <div>
                    <label for="transaction_date" class="block text-sm font-semibold text-brand-text mb-2">Tanggal Transaksi <span class="text-brand-danger">*</span></label>
                    <input type="date" name="transaction_date" id="transaction_date" required value="{{ old('transaction_date', date('Y-m-d')) }}"
                        class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                </div>

                <!-- Unit Usaha -->
                <div>
                    <label for="business_unit_id" class="block text-sm font-semibold text-brand-text mb-2">Unit Usaha BUMDes <span class="text-brand-danger">*</span></label>
                    <select name="business_unit_id" id="business_unit_id" required class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                        <option value="">-- Pilih Unit Usaha --</option>
                        @foreach ($businessUnits as $bu)
                            <option value="{{ $bu->id }}" {{ old('business_unit_id') == $bu->id ? 'selected' : '' }}>{{ $bu->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Kategori Pengeluaran -->
                <div>
                    <label for="transaction_category_id" class="block text-sm font-semibold text-brand-text mb-2">Kategori Pengeluaran <span class="text-brand-danger">*</span></label>
                    <select name="transaction_category_id" id="transaction_category_id" required class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('transaction_category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->code ? '[' . $cat->code . '] ' : '' }}{{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Nominal -->
                <div>
                    <label for="amount" class="block text-sm font-semibold text-brand-text mb-2">Nominal Jumlah (Rupiah) <span class="text-brand-danger">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-brand-muted font-bold text-sm">
                            Rp
                        </div>
                        <input type="number" name="amount" id="amount" required min="1" step="any" value="{{ old('amount') }}"
                            class="block w-full pl-12 pr-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm font-semibold text-brand-danger"
                            placeholder="Contoh: 750000">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Pihak Penerima -->
                <div>
                    <label for="recipient_payer_name" class="block text-sm font-semibold text-brand-text mb-2">Pihak Penerima / Kepada <span class="text-brand-danger">*</span></label>
                    <input type="text" name="recipient_payer_name" id="recipient_payer_name" required value="{{ old('recipient_payer_name') }}"
                        class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                        placeholder="Contoh: Toko Bangunan Subur / CV. Abadi">
                </div>

                <!-- Nomor Bukti -->
                <div>
                    <label for="proof_number" class="block text-sm font-semibold text-brand-text mb-2">Nomor Kuitansi / Bukti (Opsional)</label>
                    <input type="text" name="proof_number" id="proof_number" value="{{ old('proof_number') }}"
                        class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                        placeholder="Contoh: INV-99/XII/2026">
                </div>
            </div>

            <!-- Uraian -->
            <div>
                <label for="description" class="block text-sm font-semibold text-brand-text mb-2">Uraian Transaksi / Penjelasan <span class="text-brand-danger">*</span></label>
                <textarea name="description" id="description" rows="3" required
                    class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                    placeholder="Tulis uraian singkat tujuan pengeluaran kas secara jelas...">{{ old('description') }}</textarea>
            </div>

            <!-- Catatan -->
            <div>
                <label for="note" class="block text-sm font-semibold text-brand-text mb-2">Catatan Tambahan (Opsional)</label>
                <textarea name="note" id="note" rows="2"
                    class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                    placeholder="Tulis catatan pendukung lain jika dibutuhkan...">{{ old('note') }}</textarea>
            </div>

            <!-- Bukti File Upload with Alpine.js file list preview -->
            <div class="border-t border-gray-100 pt-6" x-data="{ files: [] }">
                <span class="block text-sm font-semibold text-brand-text mb-2">Unggah Bukti Dokumen / Foto Nota</span>
                <p class="text-xs text-brand-muted mb-4">Mendukung berkas Gambar (JPG, JPEG, PNG) or PDF. Maksimal ukuran file 5 MB.</p>
                
                <div class="flex items-center space-x-6">
                    <input type="file" name="proof_file[]" id="proof_file" accept="image/jpeg,image/png,image/jpg,application/pdf" multiple
                        @change="files = Array.from($event.target.files)" class="hidden">
                    <label for="proof_file" class="inline-flex items-center px-4 py-2.5 bg-emerald-50 text-brand-primary hover:bg-emerald-100 border border-emerald-100 rounded-xl text-xs font-bold transition-all cursor-pointer shadow-xs">
                        <i data-lucide="upload-cloud" class="w-4 h-4 mr-2"></i>
                        Pilih Berkas Lampiran
                    </label>
                    <span class="text-xs text-brand-muted" x-show="files.length === 0">Belum ada file terpilih</span>
                </div>

                <!-- File List Preview -->
                <div class="mt-4 space-y-2" x-show="files.length > 0" style="display: none;">
                    <div class="text-xs font-bold text-brand-text uppercase tracking-wider">File Terpilih:</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-for="(file, index) in files" :key="index">
                            <div class="flex items-center justify-between p-3 bg-brand-light border border-gray-200 rounded-xl">
                                <div class="flex items-center space-x-2.5 min-w-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 text-brand-primary shrink-0"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-brand-text truncate" x-text="file.name"></div>
                                        <div class="text-[10px] text-brand-muted" x-text="(file.size/1024/1024).toFixed(2) + ' MB'"></div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Submit buttons -->
            <div class="pt-6 border-t border-gray-100 flex justify-end space-x-3">
                <a href="{{ route('transactions.index') }}" class="px-6 py-2.5 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-sm transition-all">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-brand-danger hover:bg-red-800 text-white font-bold rounded-xl text-sm transition-all shadow-md flex items-center space-x-1.5">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Catat Pengeluaran</span>
                </button>
            </div>

        </form>
    </div>
</div>
@endsection

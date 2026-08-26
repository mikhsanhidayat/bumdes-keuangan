@extends('layouts.app', ['title' => 'Buat Koreksi Transaksi'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <a href="{{ route('transactions.index') }}" class="hover:text-brand-primary">Transaksi</a>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <a href="{{ route('transactions.show', $transaction->id) }}" class="hover:text-brand-primary">Detail</a>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Koreksi</span>
</li>
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-8" x-data="{
    reason: '',
    amount: {{ $transaction->amount }},
    originalType: '{{ $transaction->type }}',
    originalAmount: {{ $transaction->amount }},
    newType: '{{ $transaction->type }}',
    
    // Live Cash Impact Preview Calculations
    get reversingEffect() {
        return this.originalType === 'income' ? -this.originalAmount : this.originalAmount;
    },
    get replacementEffect() {
        return this.newType === 'income' ? parseFloat(this.amount || 0) : -parseFloat(this.amount || 0);
    },
    get netImpact() {
        return this.reversingEffect + this.replacementEffect;
    }
}">
    <!-- Page Header -->
    <div>
        <h1 class="text-2xl font-bold text-brand-text">Koreksi Transaksi {{ $transaction->transaction_number }}</h1>
        <p class="text-sm text-brand-muted">Ralat data transaksi keuangan lama secara aman (Audit-Safe)</p>
    </div>

    <!-- Error warnings -->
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

    <!-- Source Transaction Card -->
    <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs relative overflow-hidden">
        <div class="absolute top-0 left-0 w-1.5 h-full bg-orange-400"></div>
        <h3 class="font-bold text-sm text-brand-text mb-4 uppercase tracking-wider text-orange-600 flex items-center">
            <i data-lucide="alert-triangle" class="w-4 h-4 mr-2"></i>
            Transaksi Sumber yang Salah
        </h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs text-brand-muted leading-relaxed">
            <div>
                <span class="block font-semibold">Tipe & Nomor:</span>
                <span class="font-bold text-brand-text capitalize">{{ $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }} ({{ $transaction->transaction_number }})</span>
            </div>
            <div>
                <span class="block font-semibold">Tanggal & Unit:</span>
                <span class="text-brand-text font-semibold">{{ $transaction->transaction_date }} • {{ $transaction->businessUnit->name }}</span>
            </div>
            <div>
                <span class="block font-semibold">Kategori & Pihak:</span>
                <span class="text-brand-text font-semibold">{{ $transaction->transactionCategory->name }} • {{ $transaction->recipient_payer_name }}</span>
            </div>
            <div>
                <span class="block font-semibold">Nominal Asli:</span>
                <span class="font-extrabold text-brand-text text-sm {{ $transaction->type === 'income' ? 'text-brand-primary' : 'text-brand-danger' }}">
                    Rp{{ number_format($transaction->amount, 0, ',', '.') }}
                </span>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-gray-100 text-xs">
            <span class="font-semibold text-brand-muted">Uraian Asli:</span>
            <span class="text-brand-text block mt-1 p-2.5 bg-brand-light/40 rounded-lg italic">"{{ $transaction->description }}"</span>
        </div>
    </div>

    <!-- Correction Form -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <form action="{{ route('transactions.correct.post', $transaction->id) }}" method="POST" enctype="multipart/form-data" class="p-8 space-y-6">
            @csrf

            <!-- Section 1: Alasan Koreksi -->
            <div class="space-y-4">
                <h2 class="text-base font-bold text-brand-text flex items-center border-b border-gray-100 pb-3">
                    <span class="w-6 h-6 bg-orange-50 text-orange-500 rounded-full flex items-center justify-center text-xs mr-2 font-extrabold">1</span>
                    Alasan Koreksi Diajukan <span class="text-brand-danger ml-1">*</span>
                </h2>
                <div>
                    <textarea name="reason" id="reason" rows="3" required x-model="reason"
                        class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                        placeholder="Tulis alasan mengapa transaksi ini harus dikoreksi... (misal: Salah input nominal, Salah memilih kategori unit usaha)"></textarea>
                    <p class="text-[10px] text-brand-muted mt-1.5">Alasan koreksi akan disimpan permanen dan dicantumkan pada laporan riwayat audit log.</p>
                </div>
            </div>

            <!-- Section 2: Data Pengganti -->
            <div class="space-y-6 pt-4">
                <h2 class="text-base font-bold text-brand-text flex items-center border-b border-gray-100 pb-3">
                    <span class="w-6 h-6 bg-emerald-50 text-brand-primary rounded-full flex items-center justify-center text-xs mr-2 font-extrabold">2</span>
                    Data Transaksi Pengganti (Data Valid)
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <!-- Tanggal -->
                    <div>
                        <label for="transaction_date" class="block text-sm font-semibold text-brand-text mb-2">Tanggal Transaksi Baru <span class="text-brand-danger">*</span></label>
                        <input type="date" name="transaction_date" id="transaction_date" required value="{{ old('transaction_date', $transaction->transaction_date) }}"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                    </div>

                    <!-- Unit Usaha -->
                    <div>
                        <label for="business_unit_id" class="block text-sm font-semibold text-brand-text mb-2">Unit Usaha BUMDes <span class="text-brand-danger">*</span></label>
                        <select name="business_unit_id" id="business_unit_id" required class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                            @foreach ($businessUnits as $bu)
                                <option value="{{ $bu->id }}" {{ old('business_unit_id', $transaction->business_unit_id) == $bu->id ? 'selected' : '' }}>{{ $bu->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <!-- Kategori -->
                    <div>
                        <label for="transaction_category_id" class="block text-sm font-semibold text-brand-text mb-2">Kategori Transaksi <span class="text-brand-danger">*</span></label>
                        <select name="transaction_category_id" id="transaction_category_id" required 
                            @change="const opt = $event.target.options[$event.target.selectedIndex]; newType = opt.getAttribute('data-type');"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" data-type="{{ $cat->type }}" {{ old('transaction_category_id', $transaction->transaction_category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->code ? '[' . $cat->code . '] ' : '' }}{{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Nominal -->
                    <div>
                        <label for="amount" class="block text-sm font-semibold text-brand-text mb-2">Nominal Baru (Rupiah) <span class="text-brand-danger">*</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-brand-muted font-bold text-sm">
                                Rp
                            </div>
                            <input type="number" name="amount" id="amount" required min="1" step="any" x-model="amount"
                                class="block w-full pl-12 pr-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm font-semibold"
                                placeholder="Masukkan nominal jumlah yang benar">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <!-- Pihak Terkait -->
                    <div>
                        <label for="recipient_payer_name" class="block text-sm font-semibold text-brand-text mb-2">Nama Pihak Pembayar / Penerima <span class="text-brand-danger">*</span></label>
                        <input type="text" name="recipient_payer_name" id="recipient_payer_name" required value="{{ old('recipient_payer_name', $transaction->recipient_payer_name) }}"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                    </div>

                    <!-- Nomor Bukti -->
                    <div>
                        <label for="proof_number" class="block text-sm font-semibold text-brand-text mb-2">Nomor Kuitansi / Bukti Baru (Opsional)</label>
                        <input type="text" name="proof_number" id="proof_number" value="{{ old('proof_number', $transaction->proof_number) }}"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                    </div>
                </div>

                <!-- Uraian Baru -->
                <div>
                    <label for="description" class="block text-sm font-semibold text-brand-text mb-2">Uraian Transaksi Baru <span class="text-brand-danger">*</span></label>
                    <textarea name="description" id="description" rows="3" required
                        class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                        placeholder="Tulis alasan & uraian pembukuan yang benar...">{{ old('description', $transaction->description) }}</textarea>
                </div>

                <!-- Catatan Baru -->
                <div>
                    <label for="note" class="block text-sm font-semibold text-brand-text mb-2">Catatan Tambahan Baru (Opsional)</label>
                    <textarea name="note" id="note" rows="2"
                        class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">{{ old('note', $transaction->note) }}</textarea>
                </div>
            </div>

            <!-- Upload Bukti Pengganti -->
            <div class="border-t border-gray-100 pt-6" x-data="{ files: [] }">
                <span class="block text-sm font-semibold text-brand-text mb-2">Unggah Bukti Baru (Opsional)</span>
                <p class="text-xs text-brand-muted mb-4">Jika ada nota/kuitansi pengganti yang benar. Maksimal 5 MB.</p>
                <div class="flex items-center space-x-6">
                    <input type="file" name="proof_file[]" id="proof_file" accept="image/jpeg,image/png,image/jpg,application/pdf" multiple
                        @change="files = Array.from($event.target.files)" class="hidden">
                    <label for="proof_file" class="inline-flex items-center px-4 py-2.5 bg-emerald-50 text-brand-primary hover:bg-emerald-100 border border-emerald-100 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        <i data-lucide="upload-cloud" class="w-4 h-4 mr-2"></i>
                        Pilih Berkas Lampiran Baru
                    </label>
                </div>
                <!-- File List Preview -->
                <div class="mt-4 space-y-2" x-show="files.length > 0" style="display: none;">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <template x-for="(file, index) in files" :key="index">
                            <div class="flex items-center justify-between p-3 bg-brand-light border border-gray-200 rounded-xl">
                                <div class="flex items-center space-x-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 text-brand-primary shrink-0"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/></svg>
                                    <span class="text-xs font-semibold text-brand-text truncate" x-text="file.name"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Section 3: Live Preview Dampak Koreksi -->
            <div class="border-t border-gray-100 pt-6 space-y-4">
                <h2 class="text-base font-bold text-brand-text flex items-center">
                    <i data-lucide="eye" class="w-5 h-5 mr-2 text-brand-primary"></i>
                    Preview Dampak Kas Bersama
                </h2>
                
                <div class="p-5 bg-brand-light/40 border border-gray-100 rounded-2xl grid grid-cols-1 sm:grid-cols-3 gap-6 text-center text-sm">
                    <!-- Efek 1: Pembalik -->
                    <div class="p-4 bg-white rounded-xl border border-gray-150 shadow-2xs">
                        <span class="block text-xs font-semibold text-brand-muted uppercase">Dampak Pembalik</span>
                        <span class="block text-base font-bold mt-2" :class="reversingEffect >= 0 ? 'text-brand-primary' : 'text-brand-danger'">
                            <span x-text="reversingEffect >= 0 ? '+' : '-'"></span>Rp<span x-text="Math.abs(reversingAmount).toLocaleString('id-ID')"></span>
                        </span>
                    </div>
                    <!-- Efek 2: Pengganti -->
                    <div class="p-4 bg-white rounded-xl border border-gray-150 shadow-2xs">
                        <span class="block text-xs font-semibold text-brand-muted uppercase">Dampak Pengganti</span>
                        <span class="block text-base font-bold mt-2" :class="replacementEffect >= 0 ? 'text-brand-primary' : 'text-brand-danger'">
                            <span x-text="replacementEffect >= 0 ? '+' : '-'"></span>Rp<span x-text="Math.abs(amount || 0).toLocaleString('id-ID')"></span>
                        </span>
                    </div>
                    <!-- Efek 3: Net Cash Impact -->
                    <div class="p-4 bg-white rounded-xl border border-gray-150 shadow-2xs">
                        <span class="block text-xs font-semibold text-brand-muted uppercase">Efek Bersih pada Kas</span>
                        <span class="block text-lg font-extrabold mt-1.5" :class="netImpact >= 0 ? 'text-brand-primary' : 'text-brand-danger'">
                            <span x-text="netImpact >= 0 ? '+' : '-'"></span>Rp<span x-text="Math.abs(netImpact).toLocaleString('id-ID')"></span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Submit buttons -->
            <div class="pt-6 border-t border-gray-100 flex justify-end space-x-3">
                <a href="{{ route('transactions.show', $transaction->id) }}" class="px-6 py-2.5 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-sm transition-all">
                    Batal
                </a>
                <button type="submit" :disabled="reason.length < 5"
                    class="px-6 py-2.5 bg-orange-500 hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold rounded-xl text-sm transition-all shadow-md flex items-center space-x-1.5">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                    <span>Konfirmasi Simpan Koreksi</span>
                </button>
            </div>

        </form>
    </div>
</div>
@endsection

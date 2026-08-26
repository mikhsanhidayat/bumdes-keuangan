@extends('layouts.app', ['title' => 'Detail Transaksi ' . $transaction->transaction_number])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <a href="{{ route('transactions.index') }}" class="hover:text-brand-primary">Transaksi</a>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Detail Transaksi</span>
</li>
@endsection

@section('content')
<div class="space-y-8" x-data="{ activeTab: 'details', previewUrl: '', previewName: '', previewType: '' }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <div class="flex items-center space-x-3">
                <h1 class="text-2xl font-bold text-brand-text">{{ $transaction->transaction_number }}</h1>
                @php
                    $statusColor = match($transaction->status) {
                        'recorded' => 'bg-emerald-50 text-brand-primary border-emerald-100',
                        'corrected' => 'bg-orange-50 text-orange-600 border-orange-100',
                        'reversing' => 'bg-red-50 text-brand-danger border-red-100',
                        'replacement' => 'bg-indigo-50 text-brand-purple border-indigo-100',
                        default => 'bg-gray-50 text-gray-600 border-gray-100'
                    };
                    $statusText = match($transaction->status) {
                        'recorded' => 'Tercatat',
                        'corrected' => 'Dikoreksi',
                        'reversing' => 'Pembalik',
                        'replacement' => 'Pengganti',
                        default => $transaction->status
                    };
                @endphp
                <span class="inline-block px-2.5 py-1 text-xs font-bold border rounded-full {{ $statusColor }}">
                    {{ $statusText }}
                </span>
            </div>
            <p class="text-sm text-brand-muted mt-1">Dicatat pada {{ \Carbon\Carbon::parse($transaction->created_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }} oleh {{ $transaction->creator->name }}</p>
        </div>
        
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('transactions.print', $transaction->id) }}" target="_blank"
                class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak Kuitansi</span>
            </a>

            @if(in_array($transaction->status, ['recorded', 'replacement']))
                @can('correct transactions')
                    <a href="{{ route('transactions.correct', $transaction->id) }}"
                        class="inline-flex items-center px-4 py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                        <span>Buat Koreksi</span>
                    </a>
                @endcan
            @endif
            <a href="{{ route('transactions.index') }}"
                class="inline-flex items-center px-4 py-2.5 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl transition-all text-sm">
                Kembali
            </a>
        </div>
    </div>

    <!-- Alert Status Transaksi -->
    @if ($transaction->status === 'corrected')
        <div class="p-4 bg-orange-50 border-l-4 border-orange-500 rounded-r-xl text-orange-800 text-sm flex items-start space-x-3">
            <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
            <div>
                <span class="font-bold">Transaksi Telah Dikoreksi.</span> Nilai mutasi nominal dari transaksi ini telah dinetralkan oleh transaksi pembalik. Silakan lihat riwayat timeline koreksi di bagian bawah halaman.
            </div>
        </div>
    @elseif ($transaction->status === 'reversing')
        <div class="p-4 bg-red-50 border-l-4 border-brand-danger rounded-r-xl text-brand-danger text-sm flex items-start space-x-3">
            <i data-lucide="shield-alert" class="w-5 h-5 shrink-0 mt-0.5"></i>
            <div>
                <span class="font-bold">Transaksi Pembalik.</span> Transaksi ini bertindak sebagai penyeimbang/penetral kesalahan transaksi sumber. Transaksi ini tidak dapat dikoreksi kembali.
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left Side: Details & Attachments Tabs -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
                <!-- Tab Headers -->
                <div class="bg-brand-light/50 border-b border-gray-100 flex">
                    <button @click="activeTab = 'details'" 
                        :class="activeTab === 'details' ? 'border-b-2 border-brand-primary text-brand-primary font-bold' : 'text-brand-muted hover:text-brand-text'"
                        class="px-6 py-4 text-sm font-semibold transition-colors flex items-center">
                        <i data-lucide="list" class="w-4 h-4 mr-2"></i>
                        Detail Rincian
                    </button>
                    <button @click="activeTab = 'attachments'" 
                        :class="activeTab === 'attachments' ? 'border-b-2 border-brand-primary text-brand-primary font-bold' : 'text-brand-muted hover:text-brand-text'"
                        class="px-6 py-4 text-sm font-semibold transition-colors flex items-center">
                        <i data-lucide="paperclip" class="w-4 h-4 mr-2"></i>
                        Bukti Lampiran ({{ $transaction->attachments->count() }})
                    </button>
                </div>

                <!-- Tab Body: Details -->
                <div class="p-8 space-y-6" x-show="activeTab === 'details'">
                    <!-- Amount Header -->
                    <div class="text-center py-6 bg-brand-light/20 rounded-2xl border border-gray-100/60">
                        <span class="block text-xs font-bold text-brand-muted uppercase tracking-wider">Jumlah Nominal Mutasi</span>
                        <h2 class="text-3xl font-extrabold mt-2 {{ $transaction->type === 'income' ? 'text-brand-primary' : 'text-brand-danger' }}">
                            {{ $transaction->type === 'income' ? '+' : '-' }}Rp{{ number_format($transaction->amount, 0, ',', '.') }}
                        </h2>
                        <span class="inline-block mt-3 px-3 py-1 bg-white border rounded-full text-xs font-bold capitalize text-brand-muted">
                            {{ $transaction->type === 'income' ? 'Pemasukan Kas' : 'Pengeluaran Kas' }}
                        </span>
                    </div>

                    <!-- Details Table -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                        <div class="space-y-4">
                            <div>
                                <span class="block text-xs font-semibold text-brand-muted">Unit Usaha BUMDes</span>
                                <span class="font-bold text-brand-text">{{ $transaction->businessUnit->name }}</span>
                            </div>
                            <div>
                                <span class="block text-xs font-semibold text-brand-muted">Kategori Transaksi</span>
                                <span class="font-bold text-brand-text">{{ $transaction->transactionCategory->name }}</span>
                            </div>
                            <div>
                                <span class="block text-xs font-semibold text-brand-muted">Pihak Penerima / Pembayar</span>
                                <span class="font-bold text-brand-text">{{ $transaction->recipient_payer_name }}</span>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <span class="block text-xs font-semibold text-brand-muted">Tanggal Transaksi</span>
                                <span class="font-bold text-brand-text">{{ \Carbon\Carbon::parse($transaction->transaction_date)->timezone('Asia/Jakarta')->format('d F Y') }}</span>
                            </div>
                            <div>
                                <span class="block text-xs font-semibold text-brand-muted">Nomor Kuitansi / Referensi Bukti</span>
                                <span class="font-bold text-brand-text">{{ $transaction->proof_number ?? 'Tidak Ada' }}</span>
                            </div>
                            <div>
                                <span class="block text-xs font-semibold text-brand-muted">Tahun Buku Aktif</span>
                                <span class="font-bold text-brand-text">Tahun {{ $transaction->fiscalYear->year }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="pt-6 border-t border-gray-100">
                        <span class="block text-xs font-semibold text-brand-muted mb-2">Uraian / Penjelasan</span>
                        <div class="p-4 bg-brand-light/30 border border-gray-100 rounded-xl text-brand-text leading-relaxed">
                            {{ $transaction->description }}
                        </div>
                    </div>

                    <!-- Note -->
                    @if ($transaction->note)
                        <div>
                            <span class="block text-xs font-semibold text-brand-muted mb-2">Catatan Tambahan</span>
                            <div class="p-4 bg-brand-light/30 border border-gray-100 rounded-xl text-brand-text text-xs italic">
                                {{ $transaction->note }}
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Tab Body: Attachments -->
                <div class="p-8 space-y-6" x-show="activeTab === 'attachments'" style="display: none;">
                    @if ($transaction->attachments->count() > 0)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach ($transaction->attachments as $attach)
                                @php
                                    $isImage = in_array(strtolower(pathinfo($attach->original_name, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png']);
                                    $fileUrl = route('transactions.attachment.stream', [$transaction->id, $attach->id]);
                                @endphp
                                <div class="bg-white border border-gray-200 rounded-xl overflow-hidden flex flex-col justify-between shadow-xs hover:border-brand-primary/50 transition-all">
                                    
                                    <!-- Image Thumbnail / File Symbol -->
                                    <div class="h-40 bg-brand-light flex items-center justify-center overflow-hidden border-b border-gray-100 relative group">
                                        @if ($isImage)
                                            <img src="{{ $fileUrl }}" class="w-full h-full object-cover">
                                            <!-- Preview Trigger -->
                                            <button @click="previewUrl = '{{ $fileUrl }}'; previewName = '{{ $attach->original_name }}'; previewType = 'image'"
                                                class="absolute inset-0 bg-brand-dark/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white font-bold text-xs space-x-1.5">
                                                <i data-lucide="eye" class="w-4 h-4"></i>
                                                <span>Lihat Pratinjau</span>
                                            </button>
                                        @else
                                            <div class="text-center space-y-2">
                                                <i data-lucide="file-text" class="w-12 h-12 text-brand-muted/70 mx-auto"></i>
                                                <span class="block text-xs font-semibold text-brand-muted uppercase">Berkas PDF</span>
                                            </div>
                                            <!-- Preview Trigger for PDF -->
                                            <button @click="previewUrl = '{{ $fileUrl }}'; previewName = '{{ $attach->original_name }}'; previewType = 'pdf'"
                                                class="absolute inset-0 bg-brand-dark/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white font-bold text-xs space-x-1.5">
                                                <i data-lucide="eye" class="w-4 h-4"></i>
                                                <span>Buka PDF</span>
                                            </button>
                                        @endif
                                    </div>

                                    <!-- Filename Details & Download Button -->
                                    <div class="p-4 flex items-center justify-between">
                                        <div class="min-w-0 pr-4">
                                            <div class="text-xs font-bold text-brand-text truncate" title="{{ $attach->original_name }}">{{ $attach->original_name }}</div>
                                            <div class="text-[10px] text-brand-muted mt-0.5">{{ number_format($attach->file_size / 1024 / 1024, 2) }} MB</div>
                                        </div>
                                        <a href="{{ $fileUrl }}" download="{{ $attach->original_name }}"
                                            class="p-2 bg-emerald-50 hover:bg-brand-primary hover:text-white rounded-lg text-brand-primary transition-all shrink-0" title="Unduh File">
                                            <i data-lucide="download" class="w-4 h-4"></i>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-12 text-brand-muted">
                            <i data-lucide="paperclip" class="w-12 h-12 text-brand-muted/40 mx-auto mb-2"></i>
                            <p class="font-bold">Tidak Ada Bukti Lampiran</p>
                            <p class="text-xs text-gray-400 mt-1">Transaksi ini dicatat tanpa mengunggah berkas nota/kuitansi.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Timeline Koreksi Transaksi -->
            @if ($transaction->status !== 'recorded' || $transaction->sourceCorrection || $transaction->reversingCorrection || $transaction->replacementCorrection)
                <div class="bg-white border border-gray-100 rounded-2xl p-8 shadow-xs space-y-6">
                    <h3 class="font-bold text-brand-text flex items-center border-b border-gray-100 pb-3">
                        <i data-lucide="history" class="w-5 h-5 mr-2 text-brand-primary"></i>
                        Linimasa & Riwayat Koreksi
                    </h3>
                    <div class="relative border-l-2 border-emerald-100 ml-4 pl-6 space-y-6">
                        
                        <!-- 1. Transaksi Sumber -->
                        @php
                            $sourceTx = $transaction;
                            if ($transaction->status === 'reversing' && $correction) {
                                $sourceTx = $correction->sourceTransaction;
                            } elseif ($transaction->status === 'replacement' && $correction) {
                                $sourceTx = $correction->sourceTransaction;
                            }
                        @endphp
                        <div class="relative">
                            <!-- Bullet Indicator -->
                            <span class="absolute -left-9 top-1 w-4 h-4 bg-orange-500 border-2 border-white rounded-full"></span>
                            <div class="text-xs font-semibold text-brand-muted">Tahap 1: Transaksi Sumber (Salah)</div>
                            <div class="font-bold text-brand-text mt-0.5">
                                <a href="{{ route('transactions.show', $sourceTx->id) }}" class="text-brand-primary hover:underline">
                                    {{ $sourceTx->transaction_number }}
                                </a>
                            </div>
                            <p class="text-xs text-brand-muted mt-1">Tercatat Rp{{ number_format($sourceTx->amount, 0, ',', '.') }} • {{ $sourceTx->description }}</p>
                        </div>

                        <!-- 2. Alasan Koreksi -->
                        @if ($correction)
                            <div class="relative">
                                <span class="absolute -left-9 top-1 w-4 h-4 bg-yellow-500 border-2 border-white rounded-full"></span>
                                <div class="text-xs font-semibold text-brand-muted">Alasan Koreksi Diajukan</div>
                                <div class="p-3 bg-orange-50 border border-orange-100 rounded-xl text-xs text-orange-900 mt-1 italic">
                                    "{{ $correction->reason }}"
                                </div>
                            </div>
                        @endif

                        <!-- 3. Transaksi Pembalik -->
                        @if ($correction && $correction->reversingTransaction)
                            <div class="relative">
                                <span class="absolute -left-9 top-1 w-4 h-4 bg-red-500 border-2 border-white rounded-full"></span>
                                <div class="text-xs font-semibold text-brand-muted">Tahap 2: Transaksi Pembalik (Penetral Saldo)</div>
                                <div class="font-bold text-brand-text mt-0.5">
                                    <a href="{{ route('transactions.show', $correction->reversing_transaction_id) }}" class="text-brand-primary hover:underline">
                                        {{ $correction->reversingTransaction->transaction_number }}
                                    </a>
                                </div>
                                <p class="text-xs text-brand-muted mt-1">Pembalik Rp{{ number_format($correction->reversingTransaction->amount, 0, ',', '.') }} (meniadakan dampak transaksi sumber)</p>
                            </div>
                        @endif

                        <!-- 4. Transaksi Pengganti -->
                        @if ($correction && $correction->replacementTransaction)
                            <div class="relative">
                                <span class="absolute -left-9 top-1 w-4 h-4 bg-emerald-500 border-2 border-white rounded-full"></span>
                                <div class="text-xs font-semibold text-brand-muted">Tahap 3: Transaksi Pengganti (Data Valid)</div>
                                <div class="font-bold text-brand-text mt-0.5">
                                    <a href="{{ route('transactions.show', $correction->replacement_transaction_id) }}" class="text-brand-primary hover:underline">
                                        {{ $correction->replacementTransaction->transaction_number }}
                                    </a>
                                </div>
                                <p class="text-xs text-brand-muted mt-1">Pengganti valid Rp{{ number_format($correction->replacementTransaction->amount, 0, ',', '.') }} • {{ $correction->replacementTransaction->description }}</p>
                            </div>
                        @endif

                    </div>
                </div>
            @endif
        </div>

        <!-- Right Side: Info Panel -->
        <div class="space-y-6">
            <!-- Audit Info Card -->
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs space-y-4">
                <h3 class="font-bold text-brand-text border-b border-gray-100 pb-3">Informasi Audit</h3>
                <div class="space-y-3 text-xs">
                    <div class="flex justify-between">
                        <span class="text-brand-muted">Pencatat:</span>
                        <span class="font-semibold text-brand-text">{{ $transaction->creator->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-brand-muted">Username:</span>
                        <span class="font-semibold text-brand-text">{{ $transaction->creator->username }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-brand-muted">Status Akun:</span>
                        <span class="font-semibold text-brand-primary capitalize">{{ $transaction->creator->status }}</span>
                    </div>
                    <hr class="border-gray-100">
                    <div class="flex justify-between">
                        <span class="text-brand-muted">Tanggal Input:</span>
                        <span class="font-semibold text-brand-text">{{ \Carbon\Carbon::parse($transaction->created_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-brand-muted">Terakhir Update:</span>
                        <span class="font-semibold text-brand-text">{{ \Carbon\Carbon::parse($transaction->updated_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}</span>
                    </div>
                </div>
            </div>

            <!-- Quick Guidelines -->
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs space-y-3">
                <h3 class="font-bold text-brand-text text-sm flex items-center">
                    <i data-lucide="shield-check" class="w-4 h-4 mr-2 text-brand-primary"></i>
                    Integritas Keuangan
                </h3>
                <p class="text-xs text-brand-muted leading-relaxed">
                    Setiap transaksi yang berhasil disimpan akan langsung terkunci dan memengaruhi laporan keuangan. <strong>Tidak ada fasilitas edit atau hapus langsung</strong> demi mematuhi asas audit keuangan yang bersih. Segala bentuk pembetulan kesalahan wajib dilakukan melalui mekanisme <strong>Transaksi Koreksi</strong>.
                </p>
            </div>
        </div>

    </div>

    <!-- Alpine-powered Overlay Lightbox Modal for File Previews -->
    <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs transition-opacity duration-300"
        x-show="previewUrl" style="display: none;" @keydown.escape.window="previewUrl = ''">
        
        <!-- Modal Container -->
        <div class="bg-white rounded-2xl shadow-xl max-w-4xl w-full z-10 border border-gray-100 overflow-hidden flex flex-col h-[85vh]">
            <!-- Header -->
            <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                <div class="min-w-0 pr-4">
                    <h3 class="font-bold text-brand-text truncate" x-text="previewName"></h3>
                </div>
                <div class="flex items-center space-x-2">
                    <a :href="previewUrl" download
                        class="p-2 hover:bg-brand-light rounded-lg text-brand-primary transition-all" title="Unduh File">
                        <i data-lucide="download" class="w-5 h-5"></i>
                    </a>
                    <button @click="previewUrl = ''" class="text-brand-muted hover:text-brand-text p-2 hover:bg-brand-light rounded-lg">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>

            <!-- Preview Body -->
            <div class="flex-1 bg-brand-light/40 p-6 flex items-center justify-center overflow-auto">
                <!-- If Image -->
                <template x-if="previewType === 'image'">
                    <img :src="previewUrl" class="max-w-full max-h-full object-contain rounded-lg shadow-sm border bg-white">
                </template>

                <!-- If PDF -->
                <template x-if="previewType === 'pdf'">
                    <iframe :src="previewUrl" class="w-full h-full border rounded-lg bg-white" type="application/pdf"></iframe>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection

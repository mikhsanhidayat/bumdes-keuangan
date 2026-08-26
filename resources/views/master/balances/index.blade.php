@extends('layouts.app', ['title' => 'Saldo Awal Neraca'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Master Data</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Saldo Neraca</span>
</li>
@endsection

@section('content')
<div class="space-y-8" x-data="{
    isEditing: false,
    inventory: {{ $entry ? $entry->inventory_value : 0 }},
    otherAssets: {{ $entry ? $entry->other_non_cash_assets_value : 0 }},
    liabilities: {{ $entry ? $entry->liabilities_value : 0 }},
    initialCapital: {{ $entry ? $entry->initial_capital_value : 0 }},
    additionalCapital: {{ $entry ? $entry->additional_capital_value : 0 }},
    
    // Editable Cash Value (originally read-only from cashBalance)
    cashValue: {{ $cashBalance ?? 0 }},
    
    // Read-only values from backend
    fixedAssets: {{ $fixedAssetsValue ?? 0 }},
    currentNetIncome: {{ $currentNetIncome ?? 0 }},
    liabilityDelta: {{ ($liabilityAddition ?? 0) - ($liabilityReduction ?? 0) }},
    capitalDelta: {{ $dynamicCapitalAdditions ?? 0 }},

    // Calculation properties
    get realtimeLiabilities() {
        return parseFloat(this.liabilities || 0) + parseFloat(this.liabilityDelta || 0);
    },
    get realtimeAdditionalCapital() {
        return parseFloat(this.additionalCapital || 0) + parseFloat(this.capitalDelta || 0);
    },
    get totalAssets() {
        return parseFloat(this.cashValue || 0) + parseFloat(this.fixedAssets) + parseFloat(this.inventory || 0) + parseFloat(this.otherAssets || 0);
    },
    get totalCapital() {
        return parseFloat(this.initialCapital || 0) + this.realtimeAdditionalCapital;
    },
    get computedRetainedEarnings() {
        // Rumus: Laba/Rugi Ditahan = Aktiva - Utang - Modal - Laba/Rugi Berjalan
        let assets = this.totalAssets;
        let liabilities = this.realtimeLiabilities;
        let capital = this.totalCapital;
        let netIncome = parseFloat(this.currentNetIncome || 0);
        return assets - liabilities - capital - netIncome;
    },
    get totalLiabilitiesEquity() {
        return this.realtimeLiabilities + this.totalCapital + this.computedRetainedEarnings + parseFloat(this.currentNetIncome || 0);
    },
    get discrepancy() {
        return this.totalAssets - this.totalLiabilitiesEquity;
    }
}">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Pencatatan Saldo Neraca</h1>
            <p class="text-sm text-brand-muted">Monitoring keseimbangan saldo Aktiva dan Pasiva BUMDes</p>
        </div>
        @role('super-admin')
            @if ($fiscalYear && !$hasOtherTransactions)
                <div class="flex items-center space-x-3">
                    @if ($hasPreviousYear)
                        <form action="{{ route('balances.sync', $entry->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menyinkronkan saldo awal dari saldo penutupan tahun buku sebelumnya? Semua perubahan saldo non-kas harian yang belum disimpan akan tertimpa.')">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-brand-primary border border-emerald-200 font-bold rounded-xl transition-all shadow-xs text-sm space-x-2">
                                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                <span>Tarik Saldo dari Tahun Lalu</span>
                            </button>
                        </form>
                    @endif
                    <button type="button" @click="isEditing = !isEditing"
                        class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                        <i data-lucide="edit-3" class="w-4 h-4" x-show="!isEditing"></i>
                        <i data-lucide="x" class="w-4 h-4" x-show="isEditing" style="display:none;"></i>
                        <span x-text="isEditing ? 'Batal Mengedit' : 'Edit Saldo Non-Kas'"></span>
                    </button>
                </div>
            @endif
        @endrole
    </div>

    <!-- Alert Periode Kosong -->
    @if (!$fiscalYear)
        <div class="p-8 bg-gray-50 border border-gray-200 rounded-2xl text-center text-brand-muted space-y-3">
            <i data-lucide="alert-circle" class="w-12 h-12 text-brand-muted/40 mx-auto"></i>
            <p class="font-bold text-base text-brand-text">Tahun Buku Aktif Tidak Ditemukan</p>
            <p class="text-xs max-w-md mx-auto">Untuk memulai pengisian saldo awal neraca, Super Admin wajib mengaktifkan atau membuka kembali salah satu periode tahun buku terlebih dahulu.</p>
            @role('super-admin')
                <div class="pt-2">
                    <a href="{{ route('settings.fiscal-years') }}" class="inline-flex items-center px-4 py-2 bg-brand-primary text-white text-xs font-bold rounded-xl shadow hover:bg-brand-dark transition-colors">
                        Buka Periode Tahun Buku
                    </a>
                </div>
            @endrole
        </div>
    @else
        <!-- Alert Status Keseimbangan Neraca (Diferensial) -->
        <div class="p-4 rounded-xl border flex items-start space-x-3 transition-colors duration-300"
            :class="Math.abs(discrepancy) < 0.01 ? 'bg-emerald-50 border-emerald-100 text-brand-primary' : 'bg-red-50 border-red-100 text-brand-danger'">
            
            <!-- Icon balanced -->
            <template x-if="Math.abs(discrepancy) < 0.01">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0 mt-0.5"><path d="M20 13c0 5-3.5 7.5-7.66 9.7a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 .76-.97l8-2a1 1 0 0 1 .48 0l8 2A1 1 0 0 1 20 6z"/><path d="m9 12 2 2 4-4"/></svg>
            </template>
            <!-- Icon unbalanced -->
            <template x-if="Math.abs(discrepancy) >= 0.01">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0 mt-0.5"><path d="M20 13c0 5-3.5 7.5-7.66 9.7a1 1 0 0 1-.68 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 .76-.97l8-2a1 1 0 0 1 .48 0l8 2A1 1 0 0 1 20 6z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
            </template>

            <div>
                <span class="font-bold" x-text="Math.abs(discrepancy) < 0.01 ? 'Neraca Seimbang (Balanced)!' : 'Neraca Tidak Seimbang (Unbalanced)!'"></span>
                <p class="text-xs mt-1" :class="Math.abs(discrepancy) < 0.01 ? 'text-emerald-800' : 'text-red-800'">
                    <template x-if="Math.abs(discrepancy) < 0.01">
                        <span>Selamat, persamaan dasar akuntansi Aktiva (Aset) dan Pasiva (Kewajiban + Modal) Anda sudah bernilai seimbang sempurna.</span>
                    </template>
                    <template x-if="Math.abs(discrepancy) >= 0.01">
                        <span>Perhatian: Terdapat selisih perbedaan antara Aktiva dan Pasiva sebesar <strong>Rp<span x-text="Math.abs(discrepancy).toLocaleString('id-ID')"></span></strong>. Harap ralat kembali data saldo awal non-kas Anda.</span>
                    </template>
                </p>
            </div>
        </div>

        <!-- Alert Kunci Pengaman (Safety Lock) -->
        @if ($hasOtherTransactions)
            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50 text-brand-muted flex items-start space-x-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0 mt-0.5 text-gray-500"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <div>
                    <span class="font-bold text-brand-text">Akses Edit Terkunci (Safety Lock Aktif)</span>
                    <p class="text-xs mt-1">Saldo awal neraca tidak dapat diubah karena Anda sudah mulai mencatat transaksi operasional harian pada periode tahun buku aktif ini. Jika Anda perlu melakukan penyesuaian modal, gunakan menu <strong>Transaksi</strong> dengan kategori penambahan modal.</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Form & Balance Sheets details -->
            <div class="lg:col-span-2 space-y-6">
                
                <form action="{{ route('balances.update', $entry->id) }}" method="POST" class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
                    @csrf
                    @method('PUT')

                    <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                        <span class="text-xs font-bold text-brand-muted uppercase">Saldo Awal Non-Kas Periode {{ $fiscalYear->year }}</span>
                        <span class="text-xs font-semibold text-brand-primary">Status: <span class="uppercase font-bold">{{ $fiscalYear->status }}</span></span>
                    </div>

                    <div class="p-6 space-y-4">
                        <!-- Date -->
                        <div class="max-w-xs">
                            <label for="as_of_date" class="block text-xs font-semibold text-brand-text mb-1">Tanggal Pendirian / Setoran Modal Pertama <span class="text-brand-danger">*</span></label>
                            <input type="date" name="as_of_date" id="as_of_date" required x-model="entry.as_of_date" :disabled="!isEditing"
                                max="{{ $fiscalYear->year }}-12-31"
                                class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary disabled:bg-gray-100 disabled:cursor-not-allowed">
                        </div>

                        <!-- Baris 2: Uang Sekarang & Modal Awal -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-gray-100">
                            <!-- Uang Sekarang / Kas Awal -->
                            <div>
                                <label for="cash_value" class="block text-xs font-semibold text-brand-text mb-1">Uang Sekarang / Kas Awal <span class="text-brand-danger">*</span></label>
                                <input type="number" name="cash_value" id="cash_value" required min="0" step="any" x-model="cashValue" :disabled="!isEditing"
                                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary font-semibold disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <span class="text-[10px] text-brand-muted mt-1 block">Uang kas/tunai dan saldo bank BUMDes saat ini</span>
                            </div>

                            <!-- Modal Awal Pendirian -->
                            <div>
                                <label for="initial_capital_value" class="block text-xs font-semibold text-brand-text mb-1">Modal Awal Pendirian BUMDes <span class="text-brand-danger">*</span></label>
                                <input type="number" name="initial_capital_value" id="initial_capital_value" required min="0" step="any" x-model="initialCapital" :disabled="!isEditing"
                                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary font-semibold disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <span class="text-[10px] text-brand-muted mt-1 block">Penyertaan modal desa awal saat pendirian</span>
                            </div>
                        </div>

                        <!-- Baris 3: Inventory & Other Assets -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-gray-100">
                            <!-- Inventory -->
                            <div>
                                <label for="inventory_value" class="block text-xs font-semibold text-brand-text mb-1">Nilai Persediaan Barang (Aset) <span class="text-brand-danger">*</span></label>
                                <input type="number" name="inventory_value" id="inventory_value" required min="0" step="any" x-model="inventory" :disabled="!isEditing"
                                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary font-semibold disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <span class="text-[10px] text-brand-muted mt-1 block">Persediaan stok unit usaha (toko, perkebunan, dll)</span>
                            </div>

                            <!-- Other non-cash assets -->
                            <div>
                                <label for="other_non_cash_assets_value" class="block text-xs font-semibold text-brand-text mb-1">Piutang & Aset Non-Kas Lain <span class="text-brand-danger">*</span></label>
                                <input type="number" name="other_non_cash_assets_value" id="other_non_cash_assets_value" required min="0" step="any" x-model="otherAssets" :disabled="!isEditing"
                                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary font-semibold disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <span class="text-[10px] text-brand-muted mt-1 block">Tagihan piutang pihak ketiga, dll</span>
                            </div>
                        </div>

                        <!-- Baris 4: Liabilities & Additional Capital -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-gray-100">
                            <!-- Liabilities -->
                            <div>
                                <label for="liabilities_value" class="block text-xs font-semibold text-brand-text mb-1">Kewajiban / Total Utang <span class="text-brand-danger">*</span></label>
                                <input type="number" name="liabilities_value" id="liabilities_value" required min="0" step="any" x-model="liabilities" :disabled="!isEditing"
                                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary font-semibold disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <span class="text-[10px] text-brand-muted mt-1 block">Total kewajiban utang jangka pendek/panjang BUMDes</span>
                            </div>

                            <!-- Additional Capital -->
                            <div>
                                <label for="additional_capital_value" class="block text-xs font-semibold text-brand-text mb-1">Modal Penyertaan Tambahan <span class="text-brand-danger">*</span></label>
                                <input type="number" name="additional_capital_value" id="additional_capital_value" required min="0" step="any" x-model="additionalCapital" :disabled="!isEditing"
                                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary font-semibold disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <span class="text-[10px] text-brand-muted mt-1 block">Tambahan modal penyertaan modal pihak luar / desa baru</span>
                            </div>
                        </div>

                        <!-- Baris 5: Laba/Rugi Ditahan (Hasil Otomatis) -->
                        <div class="pt-4 border-t border-gray-100">
                            <div class="flex items-center space-x-1.5 mb-1.5">
                                <label class="text-xs font-semibold text-brand-text">Laba/Rugi Ditahan (Hasil Otomatis)</label>
                                <div x-data="{ open: false }" class="relative inline-block">
                                    <button type="button" @mouseenter="open = true" @mouseleave="open = false" class="text-brand-muted hover:text-brand-primary focus:outline-none transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 mt-0.5"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                                    </button>
                                    <div x-show="open" x-transition class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-64 p-3 bg-brand-text text-white text-[10px] rounded-xl shadow-lg z-50 line-clamp-none font-normal leading-relaxed" style="display: none;">
                                        Laba/Rugi Ditahan adalah akumulasi keuntungan atau kerugian bersih BUMDes dari tahun-tahun sebelumnya yang tidak dibagikan. Sistem menghitungnya secara otomatis menggunakan rumus:
                                        <br><span class="font-bold text-emerald-400">Laba Ditahan = Total Aktiva - Utang - Modal - Laba Berjalan</span>.
                                        Hal ini menjamin neraca awal Anda selalu seimbang (Balanced).
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="retained_earnings_value" :value="computedRetainedEarnings">
                            
                            <div class="px-4 py-3 bg-brand-light/30 border border-gray-200 rounded-2xl flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    <div class="w-2.5 h-2.5 rounded-full" :class="computedRetainedEarnings >= 0 ? 'bg-emerald-500' : 'bg-red-500'"></div>
                                    <span class="text-xs font-bold text-brand-text" x-text="computedRetainedEarnings >= 0 ? 'Surplus / Keuntungan Terakumulasi' : 'Defisit / Kerugian Terakumulasi'"></span>
                                </div>
                                <span class="text-sm font-bold" :class="computedRetainedEarnings >= 0 ? 'text-brand-primary' : 'text-brand-danger'">
                                    Rp<span x-text="parseFloat(computedRetainedEarnings).toLocaleString('id-ID')"></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Submit / Edit controls -->
                    <template x-if="isEditing">
                        <div class="px-6 py-4 bg-brand-light/30 border-t border-gray-100 flex justify-end space-x-2">
                            <button type="button" @click="isEditing = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                                Simpan Perubahan Saldo
                            </button>
                        </div>
                    </template>
                </form>

            </div>

            <!-- Right Side: Real-time Balance Sheet Display (Aktiva vs Pasiva) -->
            <div class="space-y-6">
                <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs space-y-6">
                    <h3 class="font-bold text-brand-text border-b border-gray-100 pb-3 flex items-center">
                        <i data-lucide="scale" class="w-5 h-5 mr-2 text-brand-primary"></i>
                        Neraca Dinamis (Real-time)
                    </h3>

                    <!-- AKTIVA -->
                    <div class="space-y-3">
                        <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">I. AKTIVA (Aset BUMDes)</h4>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between text-brand-muted">
                                <span>Kas Bersama (Running):</span>
                                <span class="font-bold text-brand-text">Rp<span x-text="parseFloat(cashValue || 0).toLocaleString('id-ID')"></span></span>
                            </div>
                            <div class="flex justify-between text-brand-muted">
                                <span>Aset Tetap (Fisik Aktif):</span>
                                <span class="font-bold text-brand-text">Rp{{ number_format($fixedAssetsValue, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-brand-muted">
                                <span>Persediaan Barang:</span>
                                <span class="font-bold text-brand-text">Rp<span x-text="parseFloat(inventory || 0).toLocaleString('id-ID')"></span></span>
                            </div>
                            <div class="flex justify-between text-brand-muted">
                                <span>Piutang & Aset Lain:</span>
                                <span class="font-bold text-brand-text">Rp<span x-text="parseFloat(otherAssets || 0).toLocaleString('id-ID')"></span></span>
                            </div>
                            <hr class="border-gray-100">
                            <div class="flex justify-between text-brand-text font-bold text-sm bg-brand-light/50 p-2 rounded-lg">
                                <span>TOTAL AKTIVA:</span>
                                <span class="text-brand-primary">Rp<span x-text="totalAssets.toLocaleString('id-ID')"></span></span>
                            </div>
                        </div>
                    </div>

                    <!-- PASIVA -->
                    <div class="space-y-3 pt-2">
                        <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">II. PASIVA (Kewajiban & Modal)</h4>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between text-brand-muted">
                                <span>Utang / Kewajiban:</span>
                                <span class="font-bold text-brand-text">Rp<span x-text="realtimeLiabilities.toLocaleString('id-ID')"></span></span>
                            </div>
                            <div class="flex justify-between text-brand-muted">
                                <span>Total Modal Penyertaan:</span>
                                <span class="font-bold text-brand-text">Rp<span x-text="totalCapital.toLocaleString('id-ID')"></span></span>
                            </div>
                            <div class="flex justify-between text-brand-muted">
                                <span>Laba Ditahan (Tahun Lalu):</span>
                                <span class="font-bold text-brand-text">Rp<span x-text="parseFloat(computedRetainedEarnings || 0).toLocaleString('id-ID')"></span></span>
                            </div>
                            <div class="flex justify-between text-brand-muted">
                                <span>Laba/Rugi Berjalan:</span>
                                <span class="font-bold text-brand-text" :class="currentNetIncome >= 0 ? 'text-brand-primary' : 'text-brand-danger'">
                                    Rp{{ number_format($currentNetIncome, 0, ',', '.') }}
                                </span>
                            </div>
                            <hr class="border-gray-100">
                            <div class="flex justify-between text-brand-text font-bold text-sm bg-brand-light/50 p-2 rounded-lg">
                                <span>TOTAL PASIVA:</span>
                                <span class="text-brand-primary">Rp<span x-text="totalLiabilitiesEquity.toLocaleString('id-ID')"></span></span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    @endif
</div>
@endsection

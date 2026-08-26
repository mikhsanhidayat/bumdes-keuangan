@extends('layouts.app', ['title' => 'Daftar Transaksi'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Transaksi</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Daftar Transaksi</span>
</li>
@endsection

@section('content')
<div class="space-y-8">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Pencatatan Transaksi</h1>
            <p class="text-sm text-brand-muted">Daftar mutasi pemasukan dan pengeluaran kas bersama BUMDes</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('transactions.print-index', request()->query()) }}" target="_blank"
                class="inline-flex items-center px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                <i data-lucide="printer" class="w-4 h-4"></i>
                <span>Cetak Daftar</span>
            </a>
            @can('create transactions')
                <a href="{{ route('transactions.create-income') }}"
                    class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>Catat Pemasukan</span>
                </a>
                <a href="{{ route('transactions.create-expense') }}"
                    class="inline-flex items-center px-4 py-2.5 bg-brand-danger hover:bg-red-800 text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                    <i data-lucide="minus-circle" class="w-4 h-4"></i>
                    <span>Catat Pengeluaran</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Filter Card -->
    <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs">
        <form action="{{ route('transactions.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 items-end">
            <!-- Date Range -->
            <div>
                <label for="start_date" class="block text-xs font-semibold text-brand-text mb-1.5">Tanggal Mulai</label>
                <input type="date" name="start_date" id="start_date" value="{{ request('start_date') }}"
                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
            </div>
            <div>
                <label for="end_date" class="block text-xs font-semibold text-brand-text mb-1.5">Tanggal Selesai</label>
                <input type="date" name="end_date" id="end_date" value="{{ request('end_date') }}"
                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
            </div>

            <!-- Jenis Transaksi -->
            <div>
                <label for="type" class="block text-xs font-semibold text-brand-text mb-1.5">Jenis Transaksi</label>
                <select name="type" id="type" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Jenis</option>
                    <option value="income" {{ request('type') == 'income' ? 'selected' : '' }}>Pemasukan</option>
                    <option value="expense" {{ request('type') == 'expense' ? 'selected' : '' }}>Pengeluaran</option>
                </select>
            </div>

            <!-- Unit Usaha -->
            <div>
                <label for="business_unit_id" class="block text-xs font-semibold text-brand-text mb-1.5">Unit Usaha</label>
                <select name="business_unit_id" id="business_unit_id" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Unit</option>
                    @foreach ($businessUnits as $bu)
                        <option value="{{ $bu->id }}" {{ request('business_unit_id') == $bu->id ? 'selected' : '' }}>{{ $bu->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Kategori -->
            <div>
                <label for="category_id" class="block text-xs font-semibold text-brand-text mb-1.5">Kategori</label>
                <select name="category_id" id="category_id" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" data-type="{{ $cat->type }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->type === 'income' ? '[Pemasukan] ' : '[Pengeluaran] ' }}{{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="flex space-x-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all text-xs flex items-center justify-center space-x-1.5 shadow-sm">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    <span>Cari</span>
                </button>
                <a href="{{ route('transactions.index') }}" class="py-2 px-3 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl transition-all text-xs flex items-center justify-center space-x-1.5">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset</span>
                </a>
            </div>
        </form>
    </div>

    <!-- Transactions List Card -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4">Nomor & Tanggal</th>
                        <th class="px-6 py-4">Unit Usaha & Kategori</th>
                        <th class="px-6 py-4">Uraian / Pihak Terkait</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Nominal</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse ($transactions as $tx)
                        <tr class="hover:bg-brand-light/20 transition-colors">
                            <td class="px-6 py-4 space-y-0.5">
                                <a href="{{ route('transactions.show', $tx->id) }}" class="font-bold text-brand-primary hover:text-brand-dark transition-colors">
                                    {{ $tx->transaction_number }}
                                </a>
                                <div class="text-xs text-brand-muted font-medium">
                                    {{ \Carbon\Carbon::parse($tx->transaction_date)->timezone('Asia/Jakarta')->format('d M Y') }}
                                </div>
                            </td>
                            <td class="px-6 py-4 space-y-1">
                                <div class="font-semibold text-brand-text">{{ $tx->businessUnit->name }}</div>
                                <span class="inline-block px-2 py-0.5 text-[10px] font-bold rounded bg-gray-50 border border-gray-100 text-brand-muted">
                                    {{ $tx->transactionCategory->name }}
                                </span>
                            </td>
                            <td class="px-6 py-4 max-w-xs">
                                <div class="font-semibold text-brand-text truncate" title="{{ $tx->description }}">{{ $tx->description }}</div>
                                <div class="text-xs text-brand-muted mt-0.5 flex items-center">
                                    <i data-lucide="user" class="w-3.5 h-3.5 mr-1 shrink-0"></i>
                                    <span class="truncate">Dari/Kepada: {{ $tx->recipient_payer_name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $statusColor = match($tx->status) {
                                        'recorded' => 'bg-emerald-50 text-brand-primary border-emerald-100',
                                        'corrected' => 'bg-orange-50 text-orange-600 border-orange-100',
                                        'reversing' => 'bg-red-50 text-brand-danger border-red-100',
                                        'replacement' => 'bg-indigo-50 text-brand-purple border-indigo-100',
                                        default => 'bg-gray-50 text-gray-600 border-gray-100'
                                    };
                                    $statusText = match($tx->status) {
                                        'recorded' => 'Tercatat',
                                        'corrected' => 'Dikoreksi',
                                        'reversing' => 'Pembalik',
                                        'replacement' => 'Pengganti',
                                        default => $tx->status
                                    };
                                @endphp
                                <span class="inline-block px-2.5 py-1 text-xs font-bold border rounded-full {{ $statusColor }}">
                                    {{ $statusText }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right font-extrabold text-base">
                                @if ($tx->type === 'income')
                                    <span class="text-brand-primary">+Rp{{ number_format($tx->amount, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-brand-danger">-Rp{{ number_format($tx->amount, 0, ',', '.') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('transactions.show', $tx->id) }}" class="inline-flex items-center px-2.5 py-1.5 bg-emerald-50 hover:bg-brand-primary hover:text-white border border-emerald-100 rounded-lg text-xs font-bold text-brand-primary transition-all">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="receipt" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Tidak Ada Transaksi Terdaftar</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination Links -->
        @if ($transactions->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-brand-light/20">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('type');
    const categorySelect = document.getElementById('category_id');
    
    if (typeSelect && categorySelect) {
        // Keep a copy of all original category options
        const originalOptions = Array.from(categorySelect.options);
        
        function filterCategories() {
            const selectedType = typeSelect.value; // 'income', 'expense', or ''
            const selectedCategoryId = categorySelect.value;
            
            // Clear current options
            categorySelect.innerHTML = '';
            
            // Re-add options that match the selected type
            originalOptions.forEach(option => {
                const optionType = option.getAttribute('data-type');
                
                // Always show "Semua Kategori" (value is "")
                if (option.value === "" || !selectedType || optionType === selectedType) {
                    categorySelect.appendChild(option);
                }
            });
            
            // If the previously selected category is no longer in the dropdown, reset to ""
            if (selectedCategoryId && !Array.from(categorySelect.options).some(opt => opt.value === selectedCategoryId)) {
                categorySelect.value = '';
            } else {
                categorySelect.value = selectedCategoryId;
            }
        }
        
        typeSelect.addEventListener('change', filterCategories);
        
        // Run once on load to handle pre-filled type filter
        filterCategories();
    }
});
</script>
@endsection

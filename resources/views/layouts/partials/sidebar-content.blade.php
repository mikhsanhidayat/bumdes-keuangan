@php
    $sidebarProfile = \App\Models\BumdesProfile::first();
@endphp
<!-- Sidebar Header / Branding -->
<div class="flex items-center px-6 h-16 border-b border-emerald-950 shrink-0 overflow-hidden bg-brand-dark/50">
    <div class="flex items-center space-x-3">
        <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center border border-emerald-800 shrink-0 overflow-hidden">
            @if($sidebarProfile && $sidebarProfile->logo_path)
                <img src="{{ asset('storage/' . $sidebarProfile->logo_path) }}" class="w-full h-full object-contain" alt="Logo">
            @else
                <i data-lucide="wallet" class="w-6 h-6 text-brand-primary"></i>
            @endif
        </div>
        <div class="text-left transition-all duration-300" x-show="sidebarOpen || mobileSidebarOpen">
            <div class="font-extrabold text-sm tracking-wide text-white leading-tight">
                {{ $sidebarProfile && $sidebarProfile->name ? explode(' ', $sidebarProfile->name)[0] : 'BUMDes' }}
            </div>
            <div class="text-[10px] text-emerald-300 font-semibold tracking-wider uppercase leading-none">Keuangan v1.0</div>
        </div>
    </div>
</div>

<!-- Sidebar Menu Scrollable Area -->
<div class="flex-1 overflow-y-auto px-4 py-6 space-y-7 scrollbar-thin scrollbar-thumb-emerald-950">
    <!-- Group: Utama -->
    <div class="space-y-2">
        <div class="text-[10px] font-bold text-emerald-400 tracking-wider uppercase px-3" x-show="sidebarOpen || mobileSidebarOpen">Menu Utama</div>
        <div class="space-y-1">
            <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-medium transition-all group {{ request()->routeIs('dashboard') ? 'bg-brand-primary text-white' : 'text-emerald-100 hover:bg-emerald-900/40 hover:text-white' }}">
                <i data-lucide="layout-dashboard" class="w-5 h-5 shrink-0"></i>
                <span class="ml-3 transition-opacity duration-300" x-show="sidebarOpen || mobileSidebarOpen">Dashboard</span>
            </a>
            
            <!-- Transaksi Section (Collapsible Menu Group) -->
            <div x-data="{ open: {{ request()->routeIs('transactions.*') ? 'true' : 'false' }} }">
                <button @click="open = !open" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all text-emerald-100 hover:bg-emerald-900/40 hover:text-white">
                    <div class="flex items-center">
                        <i data-lucide="receipt" class="w-5 h-5 shrink-0"></i>
                        <span class="ml-3 transition-opacity duration-300" x-show="sidebarOpen || mobileSidebarOpen">Transaksi</span>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" x-show="sidebarOpen || mobileSidebarOpen"></i>
                </button>
                <div class="mt-1 pl-8 space-y-1" x-show="open && (sidebarOpen || mobileSidebarOpen)" x-transition>
                    @can('create transactions')
                        <a href="{{ route('transactions.create-income') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('transactions.create-income') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                            Tambah Pemasukan
                        </a>
                        <a href="{{ route('transactions.create-expense') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('transactions.create-expense') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                            Tambah Pengeluaran
                        </a>
                    @endcan
                    <a href="{{ route('transactions.index') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('transactions.index') && !request()->routeIs('transactions.create-*') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                        Daftar Transaksi
                    </a>
                    <a href="{{ route('transactions.corrections') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('transactions.corrections') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                        Transaksi Koreksi
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Group: Master Data -->
    <div class="space-y-2">
        <div class="text-[10px] font-bold text-emerald-400 tracking-wider uppercase px-3" x-show="sidebarOpen || mobileSidebarOpen">Data Master</div>
        <div class="space-y-1">
            <a href="{{ route('business-units.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('business-units.*') ? 'bg-brand-primary text-white' : 'text-emerald-100 hover:bg-emerald-900/40 hover:text-white' }}">
                <i data-lucide="store" class="w-5 h-5 shrink-0"></i>
                <span class="ml-3 transition-opacity duration-300" x-show="sidebarOpen || mobileSidebarOpen">Unit Usaha</span>
            </a>
            <a href="{{ route('categories.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('categories.*') ? 'bg-brand-primary text-white' : 'text-emerald-100 hover:bg-emerald-900/40 hover:text-white' }}">
                <i data-lucide="tags" class="w-5 h-5 shrink-0"></i>
                <span class="ml-3 transition-opacity duration-300" x-show="sidebarOpen || mobileSidebarOpen">Kategori</span>
            </a>
            <a href="{{ route('assets.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('assets.*') ? 'bg-brand-primary text-white' : 'text-emerald-100 hover:bg-emerald-900/40 hover:text-white' }}">
                <i data-lucide="box" class="w-5 h-5 shrink-0"></i>
                <span class="ml-3 transition-opacity duration-300" x-show="sidebarOpen || mobileSidebarOpen">Daftar Aset</span>
            </a>
            <a href="{{ route('balances.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('balances.*') ? 'bg-brand-primary text-white' : 'text-emerald-100 hover:bg-emerald-900/40 hover:text-white' }}">
                <i data-lucide="scale" class="w-5 h-5 shrink-0"></i>
                <span class="ml-3 transition-opacity duration-300" x-show="sidebarOpen || mobileSidebarOpen">Saldo Neraca</span>
            </a>
        </div>
    </div>

    <!-- Group: Laporan -->
    <div class="space-y-2" x-data="{ open: {{ request()->routeIs('reports.*') ? 'true' : 'false' }} }">
        <button @click="open = !open" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all text-emerald-100 hover:bg-emerald-900/40 hover:text-white">
            <div class="flex items-center">
                <i data-lucide="file-text" class="w-5 h-5 shrink-0"></i>
                <span class="ml-3 transition-opacity duration-300" x-show="sidebarOpen || mobileSidebarOpen">Laporan Keuangan</span>
            </div>
            <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" x-show="sidebarOpen || mobileSidebarOpen"></i>
        </button>
        <div class="mt-1 pl-8 space-y-1 text-left" x-show="open && (sidebarOpen || mobileSidebarOpen)" x-transition>
            <a href="{{ route('reports.cash-book') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('reports.cash-book') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                Buku Kas Harian
            </a>
            <a href="{{ route('reports.monthly-recap') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('reports.monthly-recap') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                Rekap Bulanan
            </a>
            <a href="{{ route('reports.yearly-recap') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('reports.yearly-recap') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                Rekap Tahunan
            </a>
            <a href="{{ route('reports.profit-loss') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('reports.profit-loss') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                Laba Rugi Sederhana
            </a>
            <a href="{{ route('reports.cash-flow') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('reports.cash-flow') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                Laporan Arus Kas
            </a>
            <a href="{{ route('reports.balance-sheet') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('reports.balance-sheet') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                Neraca Sederhana
            </a>
            <a href="{{ route('reports.assets-list') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('reports.assets-list') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                Daftar Aset Fisik
            </a>
            <a href="{{ route('reports.corrections-list') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('reports.corrections-list') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                Laporan Koreksi
            </a>
        </div>
    </div>

    <!-- Group: System Management -->
    @hasanyrole('super-admin|direktur')
        <div class="space-y-2">
            <div class="text-[10px] font-bold text-emerald-400 tracking-wider uppercase px-3" x-show="sidebarOpen || mobileSidebarOpen">Sistem & Pengaturan</div>
            <div class="space-y-1">
                @role('super-admin')
                    <div x-data="{ open: {{ request()->routeIs('settings.*') ? 'true' : 'false' }} }">
                        <button @click="open = !open" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all text-emerald-100 hover:bg-emerald-900/40 hover:text-white">
                            <div class="flex items-center">
                                <i data-lucide="settings" class="w-5 h-5 shrink-0"></i>
                                <span class="ml-3 transition-opacity duration-300" x-show="sidebarOpen || mobileSidebarOpen">Pengaturan</span>
                            </div>
                            <i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" x-show="sidebarOpen || mobileSidebarOpen"></i>
                        </button>
                        <div class="mt-1 pl-8 space-y-1 text-left" x-show="open && (sidebarOpen || mobileSidebarOpen)" x-transition>
                            <a href="{{ route('settings.bumdes') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('settings.bumdes') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                                Identitas BUMDes
                            </a>
                            <a href="{{ route('settings.users') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('settings.users') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                                Akun & Hak Akses
                            </a>
                            <a href="{{ route('settings.fiscal-years') }}" class="block py-2 text-xs font-semibold rounded-lg transition-colors {{ request()->routeIs('settings.fiscal-years') ? 'text-white font-bold' : 'text-emerald-200 hover:text-white' }}">
                                Periode Tahun Buku
                            </a>
                        </div>
                    </div>
                @endrole
                <a href="{{ route('audit-logs.index') }}" class="flex items-center px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('audit-logs.*') ? 'bg-brand-primary text-white' : 'text-emerald-100 hover:bg-emerald-900/40 hover:text-white' }}">
                    <i data-lucide="history" class="w-5 h-5 shrink-0"></i>
                    <span class="ml-3 transition-opacity duration-300" x-show="sidebarOpen || mobileSidebarOpen">Audit Log</span>
                </a>
            </div>
        </div>
    @endhasanyrole
</div>

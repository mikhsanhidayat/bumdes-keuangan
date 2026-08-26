<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Beranda' }} - Keuangan BUMDes</title>
    
    <!-- Fonts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <!-- Alpine.js (Loaded via vite/app.js, but let's ensure it is configured) -->
</head>
<body class="bg-brand-light font-sans text-brand-text min-h-screen" x-data="{ sidebarOpen: true, mobileSidebarOpen: false }">

    <!-- Toast Notification Container -->
    <div class="fixed top-4 right-4 z-50 space-y-2">
        <!-- Toast Success -->
        @if(session('toast_success'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                class="flex items-center space-x-3 bg-white border-l-4 border-brand-primary shadow-xl rounded-xl p-4 max-w-sm">
                <i data-lucide="check-circle" class="w-6 h-6 text-brand-primary"></i>
                <div class="text-sm font-semibold">{{ session('toast_success') }}</div>
                <button @click="show = false" class="text-brand-muted hover:text-brand-text">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif

        <!-- Toast Error -->
        @if(session('toast_error'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                class="flex items-center space-x-3 bg-white border-l-4 border-brand-danger shadow-xl rounded-xl p-4 max-w-sm">
                <i data-lucide="alert-circle" class="w-6 h-6 text-brand-danger"></i>
                <div class="text-sm font-semibold">{{ session('toast_error') }}</div>
                <button @click="show = false" class="text-brand-muted hover:text-brand-text">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        @endif
    </div>

    <!-- Mobile Sidebar Drawer (Overlay) -->
    <div class="fixed inset-0 z-40 lg:hidden" x-show="mobileSidebarOpen" style="display: none;">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" 
            x-show="mobileSidebarOpen"
            x-transition:enter="transition duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileSidebarOpen = false"></div>

        <!-- Sidebar Content -->
        <div class="fixed inset-y-0 left-0 flex flex-col w-64 bg-brand-dark text-white border-r border-emerald-950 transition-all duration-300"
            x-show="mobileSidebarOpen"
            x-transition:enter="transition duration-300 ease-out"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition duration-300 ease-in"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full">
            @include('layouts.partials.sidebar-content')
        </div>
    </div>

    <!-- Desktop Sidebar (Collapsible) -->
    <aside class="fixed inset-y-0 left-0 hidden lg:flex lg:flex-col bg-brand-dark text-white border-r border-emerald-950 transition-all duration-300 z-30"
        :class="sidebarOpen ? 'w-64' : 'w-20'">
        @include('layouts.partials.sidebar-content')
    </aside>

    <!-- Main Content Area -->
    <div class="transition-all duration-300 min-h-screen flex flex-col"
        :class="sidebarOpen ? 'lg:pl-64' : 'lg:pl-20'">
        
        <!-- Topbar -->
        <header class="bg-white border-b border-gray-100 sticky top-0 z-20 flex items-center justify-between px-6 py-4 h-16">
            <div class="flex items-center space-x-4">
                <!-- Hamburger Mobile -->
                <button @click="mobileSidebarOpen = true" class="lg:hidden text-brand-text hover:text-brand-primary focus:outline-none">
                    <i data-lucide="menu" class="w-6 h-6"></i>
                </button>
                <!-- Collapse Desktop -->
                <button @click="sidebarOpen = !sidebarOpen" class="hidden lg:block text-brand-muted hover:text-brand-primary focus:outline-none">
                    <i data-lucide="chevron-left" class="w-6 h-6 transition-transform duration-300" :class="sidebarOpen ? '' : 'rotate-180'"></i>
                </button>
                
                <!-- Breadcrumbs -->
                <nav class="hidden sm:flex text-sm font-medium text-brand-muted" aria-label="Breadcrumb">
                    <ol class="inline-flex items-center space-x-1 md:space-x-2">
                        <li class="inline-flex items-center">
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center hover:text-brand-primary">
                                <i data-lucide="home" class="w-4 h-4 mr-2"></i>
                                Beranda
                            </a>
                        </li>
                        @yield('breadcrumbs')
                    </ol>
                </nav>
            </div>

            <!-- Right Actions -->
            <div class="flex items-center space-x-4">
                <!-- Tahun Buku Selector (Badge) -->
                @php
                    $activeYear = \App\Models\FiscalYear::where('status', 'active')->first();
                @endphp
                <div class="flex items-center space-x-1.5 bg-emerald-50 text-brand-primary px-3 py-1.5 rounded-full text-xs font-bold border border-emerald-100">
                    <span class="w-2 h-2 rounded-full bg-brand-primary animate-pulse"></span>
                    <span>Tahun Buku: {{ $activeYear?->year ?? 'Tidak Aktif' }}</span>
                </div>

                <!-- User Dropdown (Alpine) -->
                <div class="relative" x-data="{ open: false }" @click.away="open = false">
                    <button @click="open = !open" class="flex items-center space-x-3 text-sm focus:outline-none hover:opacity-80 transition-opacity">
                        <div class="w-9 h-9 bg-emerald-50 rounded-full flex items-center justify-center font-bold text-brand-primary border border-emerald-100">
                            {{ substr(Auth::user()->name, 0, 2) }}
                        </div>
                        <div class="hidden md:block text-left">
                            <div class="font-bold text-brand-text leading-tight">{{ Auth::user()->name }}</div>
                            <div class="text-xs text-brand-muted capitalize">{{ Auth::user()->roles->first()?->name ?? 'User' }}</div>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-brand-muted"></i>
                    </button>

                    <div x-show="open" style="display: none;"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 mt-2 w-48 bg-white border border-gray-100 rounded-xl shadow-lg py-1 z-30">
                        <a href="{{ route('profile') }}" class="flex items-center px-4 py-2 text-sm text-brand-text hover:bg-brand-light transition-colors">
                            <i data-lucide="user" class="w-4 h-4 mr-2.5 text-brand-muted"></i>
                            Profil Saya
                        </a>
                        <hr class="border-gray-100 my-1">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full flex items-center px-4 py-2 text-sm text-brand-danger hover:bg-red-50 transition-colors text-left">
                                <i data-lucide="log-out" class="w-4 h-4 mr-2.5"></i>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-6 md:p-8 bg-brand-light/30">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-gray-100 py-4 px-6 text-center text-xs text-brand-muted">
            &copy; 2026 BUMDes Karya Mandiri Sejahtera. Semua Hak Dilindungi.
        </footer>
    </div>

    <!-- Lucide re-creation script -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            lucide.createIcons();
        });
    </script>
</body>
</html>

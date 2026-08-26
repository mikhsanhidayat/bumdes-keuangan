@extends('layouts.auth', ['title' => 'Login'])

@section('content')
<div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-gray-100 p-8 relative overflow-hidden">
    <!-- Top Decorative Line -->
    <div class="absolute top-0 left-0 w-full h-1.5 bg-brand-primary"></div>
    
    @php
        $loginProfile = \App\Models\BumdesProfile::first();
    @endphp
    <!-- Branding Header -->
    <div class="text-center mb-8">
        <!-- Brand Icon/Logo Placeholder -->
        <div class="mx-auto w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center mb-4 border border-emerald-100 overflow-hidden">
            @if($loginProfile && $loginProfile->logo_path && Storage::disk('public')->exists($loginProfile->logo_path))
                <img src="{{ asset('storage/' . $loginProfile->logo_path) }}" class="w-full h-full object-contain" alt="Logo">
            @else
                <i data-lucide="wallet" class="w-8 h-8 text-brand-primary"></i>
            @endif
        </div>
        <h2 class="text-2xl font-bold text-brand-text">Sistem Keuangan BUMDes</h2>
        @if($loginProfile && $loginProfile->name)
            <p class="text-sm font-semibold text-emerald-600 mt-1">{{ $loginProfile->name }}</p>
        @endif
        <p class="text-xs text-brand-muted mt-1">Silakan masuk untuk mengelola keuangan BUMDes</p>
    </div>

    <!-- Error Alert -->
    @if ($errors->any())
        <div class="mb-6 p-4 bg-red-50 border-l-4 border-brand-danger rounded-r-lg text-brand-danger text-sm flex items-start space-x-3">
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

    <!-- Toast Notification (Laravel Session) -->
    @if(session('toast_success'))
        <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-brand-primary rounded-r-lg text-brand-primary text-sm flex items-start space-x-3">
            <i data-lucide="check-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
            <span>{{ session('toast_success') }}</span>
        </div>
    @endif

    <!-- Login Form -->
    <form action="{{ route('login.post') }}" method="POST" class="space-y-6">
        @csrf
        
        <div>
            <label for="login" class="block text-sm font-semibold text-brand-text mb-2">Username atau Email</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-brand-muted">
                    <i data-lucide="user" class="w-5 h-5"></i>
                </div>
                <input type="text" name="login" id="login" required value="{{ old('login') }}"
                    class="block w-full pl-11 pr-4 py-3 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text placeholder-brand-muted focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                    placeholder="Masukkan username atau email">
            </div>
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-brand-text mb-2">Kata Sandi</label>
            <div class="relative" x-data="{ show: false }">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-brand-muted">
                    <i data-lucide="lock" class="w-5 h-5"></i>
                </div>
                <input :type="show ? 'text' : 'password'" name="password" id="password" required
                    class="block w-full pl-11 pr-12 py-3 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text placeholder-brand-muted focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                    placeholder="Masukkan kata sandi">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-brand-muted hover:text-brand-primary transition-colors">
                    <i :data-lucide="show ? 'eye-off' : 'eye'" class="w-5 h-5"></i>
                </button>
            </div>
        </div>

        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <input type="checkbox" name="remember" id="remember" class="w-4 h-4 text-brand-primary border-gray-300 rounded focus:ring-brand-primary focus:ring-offset-0">
                <label for="remember" class="ml-2 text-sm font-medium text-brand-muted hover:text-brand-text transition-colors cursor-pointer select-none">Ingat saya</label>
            </div>
        </div>

        <div>
            <button type="submit"
                class="w-full py-3 px-4 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-primary flex items-center justify-center space-x-2 text-sm">
                <span>Masuk Sekarang</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>
        </div>
    </form>
    
    <div class="mt-8 text-center text-xs text-brand-muted border-t border-gray-100 pt-6">
        &copy; 2026 BUMDes Karya Mandiri Sejahtera. Semua Hak Dilindungi.
    </div>
</div>
@endsection

@extends('layouts.app', ['title' => 'Profil Saya'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Profil Saya</span>
</li>
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-8">
    
    <!-- Header Page -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Pengaturan Profil</h1>
            <p class="text-sm text-brand-muted">Perbarui data informasi akun dan kata sandi Anda</p>
        </div>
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

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        
        <!-- Sidebar Info -->
        <div class="space-y-4">
            <div class="bg-white border border-gray-100 rounded-2xl p-6 text-center shadow-xs">
                <div class="w-20 h-20 bg-emerald-50 rounded-full flex items-center justify-center font-extrabold text-2xl text-brand-primary border border-emerald-100 mx-auto mb-4">
                    {{ substr($user->name, 0, 2) }}
                </div>
                <h3 class="font-bold text-brand-text">{{ $user->name }}</h3>
                <span class="inline-block mt-2 px-3 py-1 bg-emerald-50 text-brand-primary border border-emerald-100 rounded-full text-xs font-bold capitalize">
                    {{ $user->roles->first()?->name ?? 'User' }}
                </span>
                <div class="mt-6 pt-6 border-t border-gray-100 text-left space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-brand-muted">Username:</span>
                        <span class="font-semibold text-brand-text">{{ $user->username }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-brand-muted">Email:</span>
                        <span class="font-semibold text-brand-text">{{ $user->email }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-brand-muted">Login Terakhir:</span>
                        <span class="font-semibold text-brand-text">{{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->timezone('Asia/Jakarta')->format('d M Y H:i') : '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Edit -->
        <div class="md:col-span-2 space-y-6">
            <div class="bg-white border border-gray-100 rounded-2xl p-8 shadow-xs">
                <form action="{{ route('profile.update') }}" method="POST" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <h2 class="text-lg font-bold text-brand-text border-b border-gray-100 pb-4 mb-6">Informasi Akun</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-sm font-semibold text-brand-text mb-2">Nama Lengkap</label>
                            <input type="text" name="name" id="name" required value="{{ old('name', $user->name) }}"
                                class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                        </div>
                        <div>
                            <label for="username" class="block text-sm font-semibold text-brand-text mb-2">Username</label>
                            <input type="text" name="username" id="username" required value="{{ old('username', $user->username) }}"
                                class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-brand-text mb-2">Alamat Email</label>
                        <input type="email" name="email" id="email" required value="{{ old('email', $user->email) }}"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm">
                    </div>

                    <h2 class="text-lg font-bold text-brand-text border-b border-gray-100 pb-4 mt-8 mb-6">Ubah Kata Sandi <span class="text-xs font-normal text-brand-muted">(Kosongkan jika tidak ingin diubah)</span></h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label for="password" class="block text-sm font-semibold text-brand-text mb-2">Kata Sandi Baru</label>
                            <input type="password" name="password" id="password"
                                class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                                placeholder="Minimal 8 karakter">
                        </div>
                        <div>
                            <label for="password_confirmation" class="block text-sm font-semibold text-brand-text mb-2">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" name="password_confirmation" id="password_confirmation"
                                class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                                placeholder="Ulangi kata sandi baru">
                        </div>
                    </div>

                    <div class="pt-6 border-t border-gray-100 flex justify-end">
                        <button type="submit"
                            class="px-6 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md flex items-center space-x-2 text-sm">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection

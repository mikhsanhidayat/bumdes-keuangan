@extends('layouts.app', ['title' => 'Pengguna & Hak Akses'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Pengaturan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Pengguna & Hak Akses</span>
</li>
@endsection

@section('content')
<div class="space-y-8" x-data="{ 
    addUserOpen: false, 
    editUserOpen: false, 
    resetPasswordOpen: false,
    editUser: { id: '', name: '', username: '', email: '', role: '', status: '' },
    resetUser: { id: '', name: '' }
}">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Akun & Hak Akses</h1>
            <p class="text-sm text-brand-muted">Kelola akun pengguna aplikasi dan pembagian peran tugas</p>
        </div>
        <div>
            <button @click="addUserOpen = true"
                class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Pengguna</span>
            </button>
        </div>
    </div>

    <!-- Error/Validation Warnings -->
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

    <!-- Users Table Card -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4">Nama Pengguna</th>
                        <th class="px-6 py-4">Username & Email</th>
                        <th class="px-6 py-4">Hak Akses / Peran</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse ($users as $user)
                        <tr class="hover:bg-brand-light/20 transition-colors">
                            <td class="px-6 py-4 font-bold text-brand-text">{{ $user->name }}</td>
                            <td class="px-6 py-4 space-y-0.5">
                                <div class="font-medium text-brand-text">{{ $user->username }}</div>
                                <div class="text-xs text-brand-muted">{{ $user->email }}</div>
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $role = $user->roles->first()?->name;
                                    $roleColor = match($role) {
                                        'super-admin' => 'bg-purple-50 text-brand-purple border-purple-100',
                                        'direktur' => 'bg-blue-50 text-blue-600 border-blue-100',
                                        'bendahara' => 'bg-emerald-50 text-brand-primary border-emerald-100',
                                        'pengawas' => 'bg-orange-50 text-orange-600 border-orange-100',
                                        default => 'bg-gray-50 text-gray-600 border-gray-100'
                                    };
                                @endphp
                                <span class="inline-block px-2.5 py-1 text-xs font-bold border rounded-full capitalize {{ $roleColor }}">
                                    {{ str_replace('-', ' ', $role) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if ($user->status === 'active')
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border border-emerald-100 bg-emerald-50 text-brand-primary rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand-primary mr-1.5"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border border-red-100 bg-red-50 text-brand-danger rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-brand-danger mr-1.5"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end space-x-2">
                                    <!-- Edit Button -->
                                    <button @click="
                                        editUser = { 
                                            id: '{{ $user->id }}', 
                                            name: '{{ addslashes($user->name) }}', 
                                            username: '{{ $user->username }}', 
                                            email: '{{ $user->email }}', 
                                            role: '{{ $role }}', 
                                            status: '{{ $user->status }}' 
                                        };
                                        editUserOpen = true;
                                    " class="p-1.5 hover:bg-brand-light rounded-lg text-brand-muted hover:text-brand-primary transition-all" title="Edit Akun">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </button>

                                    <!-- Reset Password Button -->
                                    <button @click="
                                        resetUser = { 
                                            id: '{{ $user->id }}', 
                                            name: '{{ addslashes($user->name) }}'
                                        };
                                        resetPasswordOpen = true;
                                    " class="p-1.5 hover:bg-brand-light rounded-lg text-brand-muted hover:text-brand-purple transition-all" title="Reset Kata Sandi">
                                        <i data-lucide="key-round" class="w-4 h-4"></i>
                                    </button>

                                    <!-- Toggle Active Status Form -->
                                    @if ($user->id !== Auth::id())
                                        <form action="{{ route('settings.users.toggle-status', $user->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengubah status akun ini?');" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="p-1.5 hover:bg-brand-light rounded-lg text-brand-muted hover:text-brand-danger transition-all" title="{{ $user->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i data-lucide="{{ $user->status === 'active' ? 'shield-alert' : 'shield-check' }}" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-brand-muted">
                                <i data-lucide="users" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                <p class="font-bold">Tidak Ada Data Pengguna</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination Links -->
        @if ($users->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-brand-light/20">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL 1: TAMBAH PENGGUNA -->
    <div x-show="addUserOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="addUserOpen = false"></div>

        <!-- Modal Box -->
        <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
            <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-brand-text">Tambah Pengguna Baru</h3>
                <button @click="addUserOpen = false" class="text-brand-muted hover:text-brand-text">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form action="{{ route('settings.users.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label for="new_name" class="block text-xs font-semibold text-brand-text mb-1">Nama Lengkap</label>
                    <input type="text" name="name" id="new_name" required value="{{ old('name') }}"
                        class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="new_username" class="block text-xs font-semibold text-brand-text mb-1">Username</label>
                        <input type="text" name="username" id="new_username" required value="{{ old('username') }}"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                    </div>
                    <div>
                        <label for="new_email" class="block text-xs font-semibold text-brand-text mb-1">Email</label>
                        <input type="email" name="email" id="new_email" required value="{{ old('email') }}"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="new_password" class="block text-xs font-semibold text-brand-text mb-1">Kata Sandi</label>
                        <input type="password" name="password" id="new_password" required
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                    </div>
                    <div>
                        <label for="new_password_confirmation" class="block text-xs font-semibold text-brand-text mb-1">Konfirmasi Sandi</label>
                        <input type="password" name="password_confirmation" id="new_password_confirmation" required
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="new_role" class="block text-xs font-semibold text-brand-text mb-1">Role / Peran</label>
                        <select name="role" id="new_role" required class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            @foreach ($roles as $roleOption)
                                <option value="{{ $roleOption->name }}">{{ str_replace('-', ' ', $roleOption->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="new_status" class="block text-xs font-semibold text-brand-text mb-1">Status</label>
                        <select name="status" id="new_status" required class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                    <button type="button" @click="addUserOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: EDIT PENGGUNA -->
    <div x-show="editUserOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="editUserOpen = false"></div>

        <!-- Modal Box -->
        <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
            <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-brand-text">Ubah Data Pengguna</h3>
                <button @click="editUserOpen = false" class="text-brand-muted hover:text-brand-text">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form :action="'{{ url('settings/users') }}' + '/' + editUser.id" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="edit_name" class="block text-xs font-semibold text-brand-text mb-1">Nama Lengkap</label>
                    <input type="text" name="name" id="edit_name" required x-model="editUser.name"
                        class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="edit_username" class="block text-xs font-semibold text-brand-text mb-1">Username</label>
                        <input type="text" name="username" id="edit_username" required x-model="editUser.username"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                    </div>
                    <div>
                        <label for="edit_email" class="block text-xs font-semibold text-brand-text mb-1">Email</label>
                        <input type="email" name="email" id="edit_email" required x-model="editUser.email"
                            class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="edit_role" class="block text-xs font-semibold text-brand-text mb-1">Role / Peran</label>
                        <select name="role" id="edit_role" required x-model="editUser.role" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            @foreach ($roles as $roleOption)
                                <option value="{{ $roleOption->name }}">{{ str_replace('-', ' ', $roleOption->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_status" class="block text-xs font-semibold text-brand-text mb-1">Status</label>
                        <select name="status" id="edit_status" required x-model="editUser.status" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                    <button type="button" @click="editUserOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: RESET PASSWORD -->
    <div x-show="resetPasswordOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="resetPasswordOpen = false"></div>

        <!-- Modal Box -->
        <div class="bg-white rounded-2xl shadow-xl max-w-sm w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300" x-data="{ showPw: false, showConfirmPw: false }">
            <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-brand-text">Reset Sandi</h3>
                <button @click="resetPasswordOpen = false; showPw = false; showConfirmPw = false;" class="text-brand-muted hover:text-brand-text">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form :action="'{{ url('settings/users') }}' + '/' + resetUser.id + '/reset-password'" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="text-xs text-brand-muted mb-2">
                    Reset kata sandi untuk pengguna <strong class="text-brand-text" x-text="resetUser.name"></strong>.
                </div>
                <div>
                    <label for="reset_password" class="block text-xs font-semibold text-brand-text mb-1">Kata Sandi Baru</label>
                    <div class="relative">
                        <input :type="showPw ? 'text' : 'password'" name="password" id="reset_password" required
                            class="block w-full pl-3 pr-10 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                            placeholder="Minimal 8 karakter">
                        <button type="button" @click="showPw = !showPw" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none">
                            <!-- Eye icon -->
                            <svg x-show="!showPw" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <!-- Eye-off icon -->
                            <svg x-show="showPw" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label for="reset_password_confirmation" class="block text-xs font-semibold text-brand-text mb-1">Ulangi Sandi Baru</label>
                    <div class="relative">
                        <input :type="showConfirmPw ? 'text' : 'password'" name="password_confirmation" id="reset_password_confirmation" required
                            class="block w-full pl-3 pr-10 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                            placeholder="Ulangi sandi baru">
                        <button type="button" @click="showConfirmPw = !showConfirmPw" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 focus:outline-none">
                            <!-- Eye icon -->
                            <svg x-show="!showConfirmPw" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <!-- Eye-off icon -->
                            <svg x-show="showConfirmPw" style="display: none;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                    <button type="button" @click="resetPasswordOpen = false; showPw = false; showConfirmPw = false;" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-brand-purple hover:bg-indigo-900 text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Reset Sandi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

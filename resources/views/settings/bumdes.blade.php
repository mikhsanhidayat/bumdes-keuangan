@extends('layouts.app', ['title' => 'Identitas BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Pengaturan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Identitas BUMDes</span>
</li>
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-brand-text">Identitas BUMDes</h1>
        <p class="text-sm text-brand-muted">Kelola data profil BUMDes dan penandatangan laporan keuangan</p>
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
        <form action="{{ route('settings.bumdes.update') }}" method="POST" enctype="multipart/form-data" class="divide-y divide-gray-100">
            @csrf
            @method('PUT')

            <!-- Section 1: Profil BUMDes -->
            <div class="p-8 space-y-6">
                <h2 class="text-lg font-bold text-brand-text flex items-center">
                    <i data-lucide="building-2" class="w-5 h-5 mr-2 text-brand-primary"></i>
                    Profil Badan Usaha
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="name" class="block text-sm font-semibold text-brand-text mb-2">Nama BUMDes <span class="text-brand-danger">*</span></label>
                        <input type="text" name="name" id="name" required value="{{ old('name', $profile->name) }}"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                            placeholder="Contoh: BUMDes Maju Mandiri">
                    </div>
                    <div>
                        <label for="legal_number" class="block text-sm font-semibold text-brand-text mb-2">Nomor Badan Hukum</label>
                        <input type="text" name="legal_number" id="legal_number" value="{{ old('legal_number', $profile->legal_number) }}"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                            placeholder="Contoh: AHU-0012345.AH.01.12">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="phone" class="block text-sm font-semibold text-brand-text mb-2">No. Telepon / WhatsApp</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $profile->phone) }}"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                            placeholder="Contoh: 081234567890">
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-semibold text-brand-text mb-2">Alamat Email</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $profile->email) }}"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                            placeholder="Contoh: bumdes@desa.id">
                    </div>
                </div>

                <div>
                    <label for="address" class="block text-sm font-semibold text-brand-text mb-2">Alamat Lengkap Kantor</label>
                    <textarea name="address" id="address" rows="3"
                        class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                        placeholder="Tulis jalan, RT/RW, Dusun, Desa, Kecamatan, dan Kabupaten">{{ old('address', $profile->address) }}</textarea>
                </div>

                <!-- Logo Upload with Alpine.js preview -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center pt-4" x-data="{ logoPreview: '{{ $profile->logo_path ? asset('storage/' . $profile->logo_path) : '' }}', removeLogo: false }">
                    <div>
                        <span class="block text-sm font-semibold text-brand-text mb-2">Logo BUMDes</span>
                        <p class="text-xs text-brand-muted">Mendukung file JPG, JPEG, PNG. Maksimal ukuran 2 MB.</p>
                    </div>
                    <div class="md:col-span-2 flex items-center space-x-6">
                        <!-- Preview Box -->
                        <div class="w-20 h-20 bg-brand-light border border-gray-200 rounded-2xl flex items-center justify-center overflow-hidden shrink-0">
                            <template x-if="logoPreview">
                                <img :src="logoPreview" class="w-full h-full object-contain">
                            </template>
                            <template x-if="!logoPreview">
                                <i data-lucide="image" class="w-8 h-8 text-brand-muted"></i>
                            </template>
                        </div>
                        
                        <!-- File Input -->
                        <div class="flex-1 flex items-center space-x-2">
                            <input type="file" name="logo" id="logo" accept="image/jpeg,image/png,image/jpg"
                                @change="const file = $event.target.files[0]; if (file) { logoPreview = URL.createObjectURL(file); removeLogo = false; }"
                                class="hidden">
                            <label for="logo" class="inline-flex items-center px-4 py-2 bg-emerald-50 text-brand-primary hover:bg-emerald-100 border border-emerald-100 rounded-xl text-xs font-bold transition-all cursor-pointer">
                                <i data-lucide="upload-cloud" class="w-4 h-4 mr-2"></i>
                                Pilih Gambar Logo
                            </label>

                            <template x-if="logoPreview">
                                <button type="button" @click="logoPreview = ''; removeLogo = true; document.getElementById('logo').value = '';"
                                    class="inline-flex items-center px-4 py-2 bg-red-50 text-red-600 hover:bg-red-100 border border-red-100 rounded-xl text-xs font-bold transition-all">
                                    <i data-lucide="trash-2" class="w-4 h-4 mr-2"></i>
                                    Hapus Logo
                                </button>
                            </template>
                            <input type="hidden" name="delete_logo" :value="removeLogo ? '1' : '0'">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: Penandatangan Laporan -->
            <div class="p-8 space-y-6">
                <h2 class="text-lg font-bold text-brand-text flex items-center">
                    <i data-lucide="user-check" class="w-5 h-5 mr-2 text-brand-primary"></i>
                    Penandatangan Laporan
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="report_location" class="block text-sm font-semibold text-brand-text mb-2">Tempat Penerbitan Laporan <span class="text-brand-danger">*</span></label>
                        <input type="text" name="report_location" id="report_location" required value="{{ old('report_location', $profile->report_location) }}"
                            class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                            placeholder="Contoh: Desa Makmur (kota/tempat ttd dibuat)">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <!-- Direktur -->
                    <div class="space-y-4">
                        <h3 class="font-bold text-sm text-brand-text border-l-2 border-brand-primary pl-2">Pihak I: Direktur / Ketua BUMDes</h3>
                        <div>
                            <label for="director_name" class="block text-xs font-semibold text-brand-muted mb-2">Nama Lengkap Direktur <span class="text-brand-danger">*</span></label>
                            <input type="text" name="director_name" id="director_name" required value="{{ old('director_name', $profile->director_name) }}"
                                class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                                placeholder="Nama lengkap + gelar">
                        </div>
                        <div>
                            <label for="director_nip" class="block text-xs font-semibold text-brand-muted mb-2">NIP / NIK Direktur (Opsional)</label>
                            <input type="text" name="director_nip" id="director_nip" value="{{ old('director_nip', $profile->director_nip) }}"
                                class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                                placeholder="Nomor identitas pegawai/KTP">
                        </div>
                    </div>

                    <!-- Bendahara -->
                    <div class="space-y-4">
                        <h3 class="font-bold text-sm text-brand-text border-l-2 border-brand-primary pl-2">Pihak II: Bendahara Keuangan</h3>
                        <div>
                            <label for="treasurer_name" class="block text-xs font-semibold text-brand-muted mb-2">Nama Lengkap Bendahara <span class="text-brand-danger">*</span></label>
                            <input type="text" name="treasurer_name" id="treasurer_name" required value="{{ old('treasurer_name', $profile->treasurer_name) }}"
                                class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                                placeholder="Nama lengkap + gelar">
                        </div>
                        <div>
                            <label for="treasurer_nip" class="block text-xs font-semibold text-brand-muted mb-2">NIP / NIK Bendahara (Opsional)</label>
                            <input type="text" name="treasurer_nip" id="treasurer_nip" value="{{ old('treasurer_nip', $profile->treasurer_nip) }}"
                                class="block w-full px-4 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-brand-text focus:outline-none focus:border-brand-primary focus:ring-2 focus:ring-brand-primary/20 transition-all text-sm"
                                placeholder="Nomor identitas pegawai/KTP">
                        </div>
                    </div>
                </div>

                <!-- Signature Image Upload with Alpine.js preview -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center pt-4 border-t border-gray-100" x-data="{ sigPreview: '{{ $profile->signature_path ? asset('storage/' . $profile->signature_path) : '' }}', removeSignature: false }">
                    <div>
                        <span class="block text-sm font-semibold text-brand-text mb-2">Gambar Tanda Tangan Digital</span>
                        <p class="text-xs text-brand-muted">Mendukung file PNG (latar transparan). Maksimal ukuran 1 MB.</p>
                    </div>
                    <div class="md:col-span-2 flex items-center space-x-6">
                        <!-- Preview Box -->
                        <div class="w-40 h-20 bg-brand-light border border-gray-200 rounded-2xl flex items-center justify-center overflow-hidden shrink-0 relative p-2">
                            <template x-if="sigPreview">
                                <img :src="sigPreview" class="max-w-full max-h-full object-contain">
                            </template>
                            <template x-if="!sigPreview">
                                <div class="text-center text-xs text-brand-muted">
                                    <i data-lucide="pen-tool" class="w-6 h-6 mx-auto mb-1 text-brand-muted/70"></i>
                                    Tanda Tangan Manual
                                </div>
                            </template>
                        </div>
                        
                        <!-- File Input -->
                        <div class="flex-1 flex items-center space-x-2">
                            <input type="file" name="signature" id="signature" accept="image/png"
                                @change="const file = $event.target.files[0]; if (file) { sigPreview = URL.createObjectURL(file); removeSignature = false; }"
                                class="hidden">
                            <label for="signature" class="inline-flex items-center px-4 py-2 bg-emerald-50 text-brand-primary hover:bg-emerald-100 border border-emerald-100 rounded-xl text-xs font-bold transition-all cursor-pointer">
                                <i data-lucide="upload-cloud" class="w-4 h-4 mr-2"></i>
                                Pilih Gambar TTD (PNG)
                            </label>

                            <template x-if="sigPreview">
                                <button type="button" @click="sigPreview = ''; removeSignature = true; document.getElementById('signature').value = '';"
                                    class="inline-flex items-center px-4 py-2 bg-red-50 text-red-600 hover:bg-red-100 border border-red-100 rounded-xl text-xs font-bold transition-all">
                                    <i data-lucide="trash-2" class="w-4 h-4 mr-2"></i>
                                    Hapus TTD
                                </button>
                            </template>
                            <input type="hidden" name="delete_signature" :value="removeSignature ? '1' : '0'">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="p-8 bg-brand-light/10 flex justify-end">
                <button type="submit"
                    class="px-6 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md flex items-center space-x-2 text-sm">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Identitas BUMDes</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

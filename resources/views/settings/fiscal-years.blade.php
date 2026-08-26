@extends('layouts.app', ['title' => 'Tahun Buku'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Pengaturan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Periode Tahun Buku</span>
</li>
@endsection

@section('content')
<div class="space-y-8" x-data="{ 
    addYearOpen: false, 
    reopenYearOpen: false,
    reopenYear: { id: '', year: '' }
}">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Tahun & Periode Buku</h1>
            <p class="text-sm text-brand-muted">Kelola tahun buku aktif, penutupan periode keuangan, dan pembukaan kembali</p>
        </div>
        <div>
            <button @click="addYearOpen = true"
                class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl transition-all shadow-md text-sm space-x-2">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Tahun Buku</span>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Info Card: Aturan Periode Buku -->
        <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs space-y-4 self-start">
            <h2 class="font-bold text-brand-text flex items-center border-b border-gray-100 pb-3">
                <i data-lucide="info" class="w-5 h-5 mr-2 text-brand-primary"></i>
                Aturan Bisnis Periode
            </h2>
            <ul class="space-y-3 text-xs text-brand-muted list-disc list-inside">
                <li>Tahun buku selalu berdurasi <strong>1 Januari–31 Desember</strong>.</li>
                <li>Hanya diperbolehkan memiliki <strong>satu tahun buku aktif</strong> dalam satu waktu pencatatan normal.</li>
                <li>Tahun buku dengan status <strong>Ditutup</strong> tidak menerima pencatatan transaksi maupun koreksi baru.</li>
                <li>Membuka kembali tahun buku yang telah ditutup hanya dapat dilakukan oleh <strong>Super Admin</strong> dengan menuliskan alasan wajib yang akan dicatat di log audit.</li>
            </ul>
        </div>

        <!-- Fiscal Years Table Card -->
        <div class="lg:col-span-2 bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                            <th class="px-6 py-4">Tahun Buku</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4">Waktu Penutupan</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm">
                        @forelse ($fiscalYears as $fy)
                            <tr class="hover:bg-brand-light/20 transition-colors">
                                <td class="px-6 py-4 font-bold text-brand-text text-base">Tahun {{ $fy->year }}</td>
                                <td class="px-6 py-4">
                                    @if ($fy->status === 'active')
                                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border border-emerald-100 bg-emerald-50 text-brand-primary rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full bg-brand-primary mr-1.5 animate-pulse"></span>
                                            Aktif
                                        </span>
                                    @elseif ($fy->status === 'reopened')
                                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border border-indigo-100 bg-indigo-50 text-brand-purple rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full bg-brand-purple mr-1.5"></span>
                                            Dibuka Kembali
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold border border-gray-200 bg-gray-50 text-brand-muted rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400 mr-1.5"></span>
                                            Ditutup
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-brand-muted text-xs">
                                    {{ $fy->closed_at ? \Carbon\Carbon::parse($fy->closed_at)->timezone('Asia/Jakarta')->format('d M Y H:i') : '-' }}
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if ($fy->status === 'active' || $fy->status === 'reopened')
                                        <!-- Close Button Form -->
                                        <form action="{{ route('settings.fiscal-years.close', $fy->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin MENUTUP tahun buku {{ $fy->year }}? Transaksi baru tidak akan bisa diinput setelah ditutup.');" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-red-50 hover:bg-brand-danger hover:text-white border border-red-100 rounded-lg text-xs font-bold text-brand-danger transition-all">
                                                <i data-lucide="lock" class="w-3.5 h-3.5 mr-1.5"></i>
                                                Tutup Buku
                                            </button>
                                        </form>
                                    @elseif ($fy->status === 'closed')
                                        <!-- Reopen Button triggering Alpine Modal -->
                                        <button @click="
                                            reopenYear = { id: '{{ $fy->id }}', year: '{{ $fy->year }}' };
                                            reopenYearOpen = true;
                                        " class="inline-flex items-center px-3 py-1.5 bg-emerald-50 hover:bg-brand-primary hover:text-white border border-emerald-100 rounded-lg text-xs font-bold text-brand-primary transition-all">
                                            <i data-lucide="unlock" class="w-3.5 h-3.5 mr-1.5"></i>
                                            Buka Kembali
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center text-brand-muted">
                                    <i data-lucide="calendar" class="w-10 h-10 mx-auto mb-2 text-brand-muted/50"></i>
                                    <p class="font-bold">Tidak Ada Data Tahun Buku</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- MODAL 1: TAMBAH TAHUN BUKU -->
    <div x-show="addYearOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="addYearOpen = false"></div>

        <!-- Modal Box -->
        <div class="bg-white rounded-2xl shadow-xl max-w-sm w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
            <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-brand-text">Tambah Tahun Buku</h3>
                <button @click="addYearOpen = false" class="text-brand-muted hover:text-brand-text">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form action="{{ route('settings.fiscal-years.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label for="year" class="block text-xs font-semibold text-brand-text mb-2">Tahun Pembukuan (YYYY)</label>
                    <input type="number" name="year" id="year" required min="2000" max="2100" value="{{ date('Y') }}"
                        class="block w-full px-3 py-2.5 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary">
                    <p class="text-[10px] text-brand-muted mt-1.5">Tahun buku baru default berstatus Ditutup jika saat ini sudah ada tahun buku aktif.</p>
                </div>
                <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                    <button type="button" @click="addYearOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Tambahkan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: BUKA KEMBALI TAHUN BUKU -->
    <div x-show="reopenYearOpen" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-gray-600/50 backdrop-blur-xs transition-opacity duration-300" @click="reopenYearOpen = false"></div>

        <!-- Modal Box -->
        <div class="bg-white rounded-2xl shadow-xl max-w-md w-full z-10 border border-gray-100 overflow-hidden transform transition-all duration-300">
            <div class="px-6 py-4 bg-brand-light/50 border-b border-gray-100 flex items-center justify-between">
                <h3 class="font-bold text-brand-text">Buka Kembali Tahun Buku</h3>
                <button @click="reopenYearOpen = false" class="text-brand-muted hover:text-brand-text">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form :action="'{{ url('settings/fiscal-years') }}' + '/' + reopenYear.id + '/reopen'" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="text-xs text-brand-danger bg-red-50 p-3 rounded-lg flex items-start space-x-2">
                    <i data-lucide="alert-triangle" class="w-4 h-4 shrink-0 mt-0.5"></i>
                    <span><strong>Peringatan!</strong> Membuka kembali tahun buku <strong x-text="reopenYear.year"></strong> berisiko merusak integrasi pelaporan jika ada transaksi baru yang dimasukkan. Tindakan ini wajib disertai alasan.</span>
                </div>
                <div>
                    <label for="reopened_reason" class="block text-xs font-semibold text-brand-text mb-2">Alasan Membuka Kembali</label>
                    <textarea name="reopened_reason" id="reopened_reason" rows="3" required
                        class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-sm focus:outline-none focus:border-brand-primary"
                        placeholder="Tulis alasan pembukaan kembali periode secara rinci..."></textarea>
                </div>
                <div class="pt-4 border-t border-gray-100 flex justify-end space-x-2">
                    <button type="button" @click="reopenYearOpen = false" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">Buka Kembali</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

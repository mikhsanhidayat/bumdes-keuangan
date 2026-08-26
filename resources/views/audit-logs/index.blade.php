@extends('layouts.app', ['title' => 'Audit Log Sistem BUMDes'])

@section('breadcrumbs')
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Sistem & Pengaturan</span>
</li>
<li class="inline-flex items-center text-brand-muted">
    <i data-lucide="chevron-right" class="w-4 h-4 mx-1"></i>
    <span>Audit Log</span>
</li>
@endsection

@section('content')
<div class="space-y-8" x-data="{ 
    openModal: false, 
    selectedLog: null,
    getChanges() { 
        if (!this.selectedLog || !this.selectedLog.properties) return [];
        let props = this.selectedLog.properties;
        let oldVal = props.old || {};
        let newVal = props.attributes || {};
        let keys = Object.keys(newVal);
        if (keys.length === 0) {
            keys = Object.keys(oldVal);
        }
        return keys.map(k => ({
            key: k,
            old: oldVal[k] !== null && oldVal[k] !== undefined ? (typeof oldVal[k] === 'object' ? JSON.stringify(oldVal[k]) : oldVal[k]) : '-',
            new: newVal[k] !== null && newVal[k] !== undefined ? (typeof newVal[k] === 'object' ? JSON.stringify(newVal[k]) : newVal[k]) : '-'
        }));
    },
    hasDiff() {
        if (!this.selectedLog || !this.selectedLog.properties) return false;
        return this.selectedLog.properties.old !== undefined || this.selectedLog.properties.attributes !== undefined;
    }
}">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between space-y-4 sm:space-y-0">
        <div>
            <h1 class="text-2xl font-bold text-brand-text">Histori Audit Log</h1>
            <p class="text-sm text-brand-muted">Catatan pelacakan aktivitas penting pengguna untuk kepatuhan transparansi keuangan</p>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-xs">
        <form action="{{ route('audit-logs.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-5 gap-4 items-end">
            <div>
                <label for="start_date" class="block text-xs font-semibold text-brand-text mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" id="start_date" value="{{ request('start_date') }}"
                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
            </div>
            <div>
                <label for="end_date" class="block text-xs font-semibold text-brand-text mb-1">Tanggal Selesai</label>
                <input type="date" name="end_date" id="end_date" value="{{ request('end_date') }}"
                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
            </div>
            <div>
                <label for="causer_id" class="block text-xs font-semibold text-brand-text mb-1">Pengguna (Pemicu)</label>
                <select name="causer_id" id="causer_id" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Pengguna</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" {{ request('causer_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="log_name" class="block text-xs font-semibold text-brand-text mb-1">Kategori Modul</label>
                <select name="log_name" id="log_name" class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
                    <option value="">Semua Modul</option>
                    @foreach ($logNames as $name)
                        <option value="{{ $name }}" {{ request('log_name') === $name ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $name)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="search" class="block text-xs font-semibold text-brand-text mb-1">Cari Keterangan</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Cari kata kunci..."
                    class="block w-full px-3 py-2 bg-brand-light/50 border border-gray-200 rounded-xl text-xs focus:outline-none focus:border-brand-primary">
            </div>
            <div class="sm:col-span-5 flex justify-end space-x-2 mt-2">
                <a href="{{ route('audit-logs.index') }}" class="px-4 py-2 border border-gray-200 text-brand-muted hover:bg-brand-light font-bold rounded-xl text-xs transition-colors text-center">
                    Reset Filter
                </a>
                <button type="submit" class="px-6 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                    Terapkan Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-brand-light/50 border-b border-gray-100 text-brand-muted text-xs font-bold uppercase">
                        <th class="px-6 py-4 text-center" style="width: 15%;">Waktu</th>
                        <th class="px-6 py-4" style="width: 15%;">Modul</th>
                        <th class="px-6 py-4" style="width: 20%;">Pengguna (Causer)</th>
                        <th class="px-6 py-4">Deskripsi Aktivitas</th>
                        <th class="px-6 py-4 text-center" style="width: 10%;">Payload</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-brand-light/10 transition-colors">
                            <td class="px-6 py-4 text-center text-brand-muted font-medium text-xs">
                                {{ \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i:s') }}
                            </td>
                            <td class="px-6 py-4">
                                @php
                                    $badgeClass = match($log->log_name) {
                                        'auth' => 'bg-blue-50 text-blue-700',
                                        'transactions' => 'bg-emerald-50 text-emerald-700',
                                        'settings' => 'bg-purple-50 text-purple-700',
                                        'assets' => 'bg-orange-50 text-orange-700',
                                        default => 'bg-gray-100 text-gray-700'
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $badgeClass }}">
                                    {{ $log->log_name ?? 'default' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 space-y-0.5">
                                <div class="font-bold text-brand-text">{{ $log->causer->name ?? 'System / Anonymous' }}</div>
                                <div class="text-[10px] text-brand-muted">{{ $log->causer->email ?? '' }}</div>
                            </td>
                            <td class="px-6 py-4 text-brand-text font-medium">
                                {{ $log->description }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <button type="button" 
                                    @click="selectedLog = {{ json_encode($log) }}; openModal = true"
                                    class="inline-flex items-center px-2.5 py-1 bg-brand-light text-brand-primary hover:bg-brand-primary hover:text-white rounded-lg text-xs font-bold transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-3.5 h-3.5 mr-1"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <span>Detail</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-brand-muted">
                                <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mx-auto mb-2 text-brand-muted/40"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                <p class="font-bold">Tidak ada catatan log aktivitas ditemukan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Alpine.js -->
    <div class="fixed inset-0 z-50 overflow-y-auto" x-show="openModal" x-cloak>
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/45 backdrop-blur-xs transition-opacity" @click="openModal = false"></div>

        <!-- Center panel -->
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white p-6 shadow-xl transition-all space-y-4"
                @click.away="openModal = false">
                
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <h3 class="text-base font-extrabold text-brand-text flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 mr-2 text-brand-primary"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 8h10"/><path d="M7 12h10"/><path d="M7 16h10"/></svg>
                        <span>Rincian Payload Audit Log</span>
                    </h3>
                    <button type="button" @click="openModal = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="space-y-4 text-xs font-semibold">
                    <div class="grid grid-cols-2 gap-4 bg-brand-light/30 p-3.5 rounded-xl border border-gray-100">
                        <div>
                            <span class="text-brand-muted block text-[10px] uppercase">Waktu Kejadian</span>
                            <span class="text-brand-text font-bold" x-text="selectedLog ? new Date(selectedLog.created_at).toLocaleString('id-ID', {dateStyle:'medium', timeStyle:'medium'}) : ''"></span>
                        </div>
                        <div>
                            <span class="text-brand-muted block text-[10px] uppercase">Aktor Pemicu</span>
                            <span class="text-brand-text font-bold" x-text="selectedLog && selectedLog.causer ? selectedLog.causer.name : 'System/Anonymous'"></span>
                        </div>
                    </div>

                    <div>
                        <span class="text-brand-muted block text-[10px] uppercase mb-1">Aksi Terlapor</span>
                        <p class="text-brand-text bg-gray-50 border border-gray-200 rounded-xl p-3 text-sm font-bold" x-text="selectedLog ? selectedLog.description : ''"></p>
                    </div>

                    <!-- Comparison Table for changes (attributes vs old) -->
                    <template x-if="hasDiff()">
                        <div class="space-y-1.5">
                            <span class="text-brand-muted block text-[10px] uppercase">Tabel Perubahan Atribut</span>
                            <div class="border border-gray-200 rounded-xl overflow-hidden shadow-xs">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-gray-50 border-b border-gray-200 text-brand-muted text-[10px] font-bold uppercase">
                                            <th class="px-4 py-2">Nama Kolom/Field</th>
                                            <th class="px-4 py-2">Nilai Lama</th>
                                            <th class="px-4 py-2">Nilai Baru</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 text-[11px] font-bold">
                                        <template x-for="item in getChanges()" :key="item.key">
                                            <tr>
                                                <td class="px-4 py-2 text-brand-primary font-mono uppercase" x-text="item.key"></td>
                                                <td class="px-4 py-2 text-brand-danger bg-red-50/20 font-mono" x-text="item.old"></td>
                                                <td class="px-4 py-2 text-brand-primary bg-emerald-50/20 font-mono" x-text="item.new"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>

                    <!-- Plain Metadata / JSON properties -->
                    <template x-if="!hasDiff() && selectedLog && selectedLog.properties && Object.keys(selectedLog.properties).length > 0">
                        <div>
                            <span class="text-brand-muted block text-[10px] uppercase mb-1">Metadata Aksi (JSON)</span>
                            <pre class="bg-gray-50 border border-gray-200 rounded-xl p-4 font-mono text-xs overflow-auto max-h-48 text-gray-800"
                                x-text="JSON.stringify(selectedLog.properties, null, 2)"></pre>
                        </div>
                    </template>
                </div>

                <!-- Modal Footer -->
                <div class="flex justify-end pt-3 border-t border-gray-100">
                    <button type="button" @click="openModal = false"
                        class="px-4 py-2 bg-brand-primary hover:bg-brand-dark text-white font-bold rounded-xl text-xs transition-colors shadow-sm">
                        Tutup Detail
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\Transaction;
use App\Models\Asset;
use Illuminate\Http\Request;

class BusinessUnitController extends Controller
{
    /**
     * Tampilkan daftar unit usaha.
     */
    public function index()
    {
        $businessUnits = BusinessUnit::orderBy('name', 'asc')->get();

        // Check for each business unit if it is used in transactions or assets
        foreach ($businessUnits as $bu) {
            $bu->is_used = Transaction::where('business_unit_id', $bu->id)->exists() ||
                           Asset::where('business_unit_id', $bu->id)->exists();
        }

        return view('master.business-units.index', compact('businessUnits'));
    }

    /**
     * Simpan unit usaha baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:business_units,code',
            'description' => 'nullable|string',
        ], [
            'name.required' => 'Nama unit usaha wajib diisi.',
            'code.unique' => 'Kode unit usaha sudah digunakan.',
        ]);

        $code = $validated['code'] ?? null;
        if (empty($code)) {
            $dateStr = \Carbon\Carbon::now()->format('dmY');
            $prefix = "U-{$dateStr}-";
            $lastUnit = BusinessUnit::where('code', 'like', $prefix . '%')
                ->orderBy('id', 'desc')
                ->first();
            $nextNum = 1;
            if ($lastUnit) {
                $lastNum = (int) substr($lastUnit->code, -4);
                $nextNum = $lastNum + 1;
            }
            $code = $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        }

        $bu = BusinessUnit::create([
            'name' => $validated['name'],
            'code' => $code,
            'description' => $validated['description'] ?? null,
            'status' => 'active',
        ]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($bu)
            ->useLog('master_data')
            ->log('Membuat unit usaha baru: ' . $bu->name);

        return redirect()->route('business-units.index')
            ->with('toast_success', 'Unit usaha baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data unit usaha.
     */
    public function update(Request $request, BusinessUnit $businessUnit)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:business_units,code,' . $businessUnit->id,
            'description' => 'nullable|string',
            'status' => 'required|string|in:active,inactive',
        ], [
            'name.required' => 'Nama unit usaha wajib diisi.',
            'code.unique' => 'Kode unit usaha sudah digunakan.',
            'status.required' => 'Status unit usaha wajib dipilih.',
        ]);

        $code = $validated['code'] ?? null;
        if (empty($code)) {
            $code = $businessUnit->code;
            if (empty($code)) {
                $dateStr = \Carbon\Carbon::now()->format('dmY');
                $prefix = "U-{$dateStr}-";
                $lastUnit = BusinessUnit::where('code', 'like', $prefix . '%')
                    ->orderBy('id', 'desc')
                    ->first();
                $nextNum = 1;
                if ($lastUnit) {
                    $lastNum = (int) substr($lastUnit->code, -4);
                    $nextNum = $lastNum + 1;
                }
                $code = $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
            }
        }

        $businessUnit->update([
            'name' => $validated['name'],
            'code' => $code,
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($businessUnit)
            ->useLog('master_data')
            ->log('Memperbarui unit usaha: ' . $businessUnit->name);

        return redirect()->route('business-units.index')
            ->with('toast_success', 'Unit usaha berhasil diperbarui.');
    }

    /**
     * Hapus unit usaha (jika belum pernah digunakan).
     */
    public function destroy(BusinessUnit $businessUnit)
    {
        // Cek apakah unit usaha telah digunakan di transaksi atau aset
        $isUsed = Transaction::where('business_unit_id', $businessUnit->id)->exists() ||
                  Asset::where('business_unit_id', $businessUnit->id)->exists();

        if ($isUsed) {
            return redirect()->route('business-units.index')
                ->with('toast_error', 'Unit usaha tidak dapat dihapus karena sudah memiliki riwayat transaksi atau data aset. Silakan nonaktifkan saja.');
        }

        $businessUnit->delete();

        activity()
            ->causedBy(auth()->user())
            ->useLog('master_data')
            ->log('Menghapus unit usaha: ' . $businessUnit->name);

        return redirect()->route('business-units.index')
            ->with('toast_success', 'Unit usaha berhasil dihapus secara permanen.');
    }
}

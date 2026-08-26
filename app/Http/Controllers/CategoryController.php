<?php

namespace App\Http\Controllers;

use App\Models\TransactionCategory;
use App\Models\Transaction;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Tampilkan daftar kategori transaksi.
     */
    public function index()
    {
        $categories = TransactionCategory::orderBy('type', 'asc')
            ->orderBy('code', 'asc')
            ->get();

        // Check if each category is used in transactions
        foreach ($categories as $cat) {
            $cat->is_used = Transaction::where('transaction_category_id', $cat->id)->exists();
        }

        return view('master.categories.index', compact('categories'));
    }

    /**
     * Simpan kategori transaksi baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:transaction_categories,code',
            'type' => 'required|string|in:income,expense',
            'classification' => 'required|string|in:operational_expense,asset_acquisition,capital_addition,other,liability_addition,liability_reduction',
            'description' => 'nullable|string',
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'code.unique' => 'Kode kategori sudah digunakan.',
            'type.required' => 'Jenis transaksi (Pemasukan/Pengeluaran) wajib dipilih.',
            'classification.required' => 'Klasifikasi laporan wajib dipilih.',
        ]);

        $code = $validated['code'] ?? null;
        if (empty($code)) {
            $dateStr = \Carbon\Carbon::now()->format('dmY');
            $prefix = ($validated['type'] === 'income' ? 'INC-' : 'EXP-') . $dateStr . '-';
            $lastCat = TransactionCategory::where('code', 'like', $prefix . '%')
                ->orderBy('id', 'desc')
                ->first();
            $nextNum = 1;
            if ($lastCat) {
                $lastNum = (int) substr($lastCat->code, -4);
                $nextNum = $lastNum + 1;
            }
            $code = $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
        }

        $cat = TransactionCategory::create([
            'name' => $validated['name'],
            'code' => $code,
            'type' => $validated['type'],
            'classification' => $validated['classification'],
            'description' => $validated['description'] ?? null,
            'status' => 'active',
        ]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($cat)
            ->useLog('master_data')
            ->log(sprintf('Membuat kategori transaksi baru (%s): %s', $cat->type, $cat->name));

        return redirect()->route('categories.index')
            ->with('toast_success', 'Kategori baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data kategori transaksi.
     */
    public function update(Request $request, TransactionCategory $category)
    {
        $isUsed = Transaction::where('transaction_category_id', $category->id)->exists();

        if ($isUsed) {
            // Jika sudah digunakan, identitas utama (name, code, type, classification) dikunci.
            // Hanya izinkan mengedit status dan deskripsi.
            $validated = $request->validate([
                'description' => 'nullable|string',
                'status' => 'required|string|in:active,inactive',
            ], [
                'status.required' => 'Status wajib dipilih.',
            ]);

            $category->update([
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
            ]);
        } else {
            // Jika belum digunakan, semua field boleh diubah
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'code' => 'nullable|string|max:50|unique:transaction_categories,code,' . $category->id,
                'type' => 'required|string|in:income,expense',
                'classification' => 'required|string|in:operational_expense,asset_acquisition,capital_addition,other,liability_addition,liability_reduction',
                'description' => 'nullable|string',
                'status' => 'required|string|in:active,inactive',
            ], [
                'name.required' => 'Nama kategori wajib diisi.',
                'code.unique' => 'Kode kategori sudah digunakan.',
                'type.required' => 'Jenis transaksi wajib dipilih.',
                'classification.required' => 'Klasifikasi laporan wajib dipilih.',
                'status.required' => 'Status wajib dipilih.',
            ]);

            $code = $validated['code'] ?? null;
            if (empty($code)) {
                $code = $category->code;
                $dateStr = \Carbon\Carbon::now()->format('dmY');
                $newPrefix = ($validated['type'] === 'income' ? 'INC-' : 'EXP-') . $dateStr . '-';
                if ($category->type !== $validated['type'] || empty($code)) {
                    $lastCat = TransactionCategory::where('code', 'like', $newPrefix . '%')
                        ->orderBy('id', 'desc')
                        ->first();
                    $nextNum = 1;
                    if ($lastCat) {
                        $lastNum = (int) substr($lastCat->code, -4);
                        $nextNum = $lastNum + 1;
                    }
                    $code = $newPrefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
                }
            }

            $category->update([
                'name' => $validated['name'],
                'code' => $code,
                'type' => $validated['type'],
                'classification' => $validated['classification'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
            ]);
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($category)
            ->useLog('master_data')
            ->log('Memperbarui kategori transaksi: ' . $category->name);

        return redirect()->route('categories.index')
            ->with('toast_success', 'Kategori berhasil diperbarui.');
    }

    /**
     * Hapus kategori transaksi (jika belum pernah digunakan).
     */
    public function destroy(TransactionCategory $category)
    {
        $isUsed = Transaction::where('transaction_category_id', $category->id)->exists();

        if ($isUsed) {
            return redirect()->route('categories.index')
                ->with('toast_error', 'Kategori tidak dapat dihapus karena sudah memiliki riwayat transaksi terkait. Silakan nonaktifkan saja.');
        }

        $category->delete();

        activity()
            ->causedBy(auth()->user())
            ->useLog('master_data')
            ->log('Menghapus kategori transaksi: ' . $category->name);

        return redirect()->route('categories.index')
            ->with('toast_success', 'Kategori berhasil dihapus secara permanen.');
    }
}

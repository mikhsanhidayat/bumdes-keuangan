<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\BusinessUnit;
use App\Models\FiscalYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AssetController extends Controller
{
    /**
     * Tampilkan daftar aset fisik.
     */
    public function index(Request $request)
    {
        $query = Asset::with('businessUnit')->orderBy('acquisition_date', 'desc')->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('asset_group')) {
            $query->where('asset_group', $request->asset_group);
        }

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('code', 'like', '%' . $request->search . '%')
                  ->orWhere('unit', 'like', '%' . $request->search . '%');
            });
        }

        $assets = $query->paginate(15)->withQueryString();
        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();

        $capitalCategories = \App\Models\TransactionCategory::where('status', 'active')
            ->where('type', 'income')
            ->where('classification', 'capital_addition')
            ->orderBy('name', 'asc')
            ->get();

        $assetCategories = \App\Models\TransactionCategory::where('status', 'active')
            ->where('type', 'expense')
            ->where('classification', 'asset_acquisition')
            ->orderBy('name', 'asc')
            ->get();

        return view('master.assets.index', compact('assets', 'businessUnits', 'capitalCategories', 'assetCategories'));
    }

    /**
     * Simpan aset baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'acquisition_date' => 'required|date',
            'acquisition_value' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
            'unit' => 'required|string|max:50',
            'asset_group' => 'required|in:persediaan,tanah,bangunan,kendaraan,mesin_peralatan,aset_lainnya',
            'business_unit_id' => 'required|exists:business_units,id',
            'condition' => 'required|in:baik,rusak_ringan,rusak_berat',
            'description' => 'nullable|string|max:1000',
            'acquisition_source' => 'required|in:saldo_awal,cash,grant',
            'capital_category_id' => 'required_if:acquisition_source,grant|nullable|exists:transaction_categories,id',
            'expense_category_id' => 'required_if:acquisition_source,cash,grant|nullable|exists:transaction_categories,id',
        ], [
            'name.required' => 'Nama aset wajib diisi.',
            'acquisition_date.required' => 'Tanggal perolehan wajib diisi.',
            'acquisition_value.required' => 'Harga perolehan wajib diisi.',
            'acquisition_value.numeric' => 'Harga perolehan harus berupa angka.',
            'acquisition_value.min' => 'Harga perolehan tidak boleh bernilai negatif.',
            'quantity.required' => 'Jumlah barang wajib diisi.',
            'quantity.integer' => 'Jumlah barang harus berupa angka bulat.',
            'quantity.min' => 'Jumlah barang minimal 1.',
            'unit.required' => 'Satuan barang wajib diisi.',
            'asset_group.required' => 'Kelompok aset wajib dipilih.',
            'business_unit_id.required' => 'Unit usaha wajib dipilih.',
            'condition.required' => 'Kondisi aset wajib dipilih.',
            'acquisition_source.required' => 'Sumber perolehan aset wajib dipilih.',
            'capital_category_id.required_if' => 'Kategori pemasukan modal wajib dipilih untuk sumber hibah.',
            'expense_category_id.required_if' => 'Kategori pengeluaran aset wajib dipilih.',
        ]);

        // Cek apakah ada tahun buku aktif
        $fiscalYear = FiscalYear::where('status', 'active')
            ->orWhere('status', 'reopened')
            ->first();

        if (!$fiscalYear) {
            return redirect()->back()->withInput()->with('toast_error', 'Pengoperasian ditolak! Tidak ada periode tahun buku yang aktif saat ini.');
        }

        // Generate Serial Code: AST-YYYY-xxxxx
        $asset = DB::transaction(function () use ($validated, $fiscalYear) {
            $dateStr = \Carbon\Carbon::parse($validated['acquisition_date'])->format('dmY');
            $prefix = "AST-{$dateStr}-";
            $lastAsset = Asset::where('code', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $nextSerial = 1;
            if ($lastAsset) {
                $lastNum = (int) substr($lastAsset->code, -4);
                $nextSerial = $lastNum + 1;
            }
            $assetCode = $prefix . str_pad($nextSerial, 4, '0', STR_PAD_LEFT);

            // Handle transactions first
            $amount = (float)$validated['acquisition_value'] * (int)$validated['quantity'];
            $capitalTxId = null;
            $expenseTxId = null;

            if ($validated['acquisition_source'] === 'cash') {
                $tx = $this->createAutoTransaction([
                    'transaction_date' => $validated['acquisition_date'],
                    'fiscal_year_id' => $fiscalYear->id,
                    'business_unit_id' => $validated['business_unit_id'],
                    'transaction_category_id' => $validated['expense_category_id'],
                    'type' => 'expense',
                    'amount' => $amount,
                    'description' => "Pembelian/perolehan aset " . $validated['name'] . " (" . $assetCode . ")",
                ]);
                $expenseTxId = $tx->id;
            } elseif ($validated['acquisition_source'] === 'grant') {
                // 1. Pemasukan Modal
                $txCap = $this->createAutoTransaction([
                    'transaction_date' => $validated['acquisition_date'],
                    'fiscal_year_id' => $fiscalYear->id,
                    'business_unit_id' => $validated['business_unit_id'],
                    'transaction_category_id' => $validated['capital_category_id'],
                    'type' => 'income',
                    'amount' => $amount,
                    'description' => "Penerimaan hibah/modal tambahan berupa aset " . $validated['name'] . " (" . $assetCode . ")",
                ]);
                $capitalTxId = $txCap->id;

                // 2. Pengeluaran Aset
                $txExp = $this->createAutoTransaction([
                    'transaction_date' => $validated['acquisition_date'],
                    'fiscal_year_id' => $fiscalYear->id,
                    'business_unit_id' => $validated['business_unit_id'],
                    'transaction_category_id' => $validated['expense_category_id'],
                    'type' => 'expense',
                    'amount' => $amount,
                    'description' => "Perolehan aset tetap dari hibah " . $validated['name'] . " (" . $assetCode . ")",
                ]);
                $expenseTxId = $txExp->id;
            } else {
                // 'saldo_awal'
                // Otomatis tambahkan ke Modal Awal (initial_capital_value) di tabel balance_entries
                $entry = \App\Models\BalanceEntry::where('fiscal_year_id', $fiscalYear->id)->first();
                if ($entry) {
                    $entry->increment('initial_capital_value', $amount);
                }
            }

            $newAsset = Asset::create([
                'code' => $assetCode,
                'name' => $validated['name'],
                'acquisition_date' => $validated['acquisition_date'],
                'acquisition_value' => $validated['acquisition_value'],
                'quantity' => $validated['quantity'],
                'unit' => $validated['unit'],
                'asset_group' => $validated['asset_group'],
                'business_unit_id' => $validated['business_unit_id'],
                'condition' => $validated['condition'],
                'description' => $validated['description'] ?? null,
                'status' => 'active',
                'capital_transaction_id' => $capitalTxId,
                'expense_transaction_id' => $expenseTxId,
            ]);

            // Audit log
            activity()
                ->causedBy(Auth::user())
                ->performedOn($newAsset)
                ->useLog('assets')
                ->log(sprintf('Menambahkan aset fisik baru %s - %s dengan nilai Rp%s (Sumber: %s)', $newAsset->code, $newAsset->name, number_format($newAsset->acquisition_value, 0, ',', '.'), $validated['acquisition_source']));

            return $newAsset;
        });

        return redirect()->route('assets.index')
            ->with('toast_success', 'Aset fisik ' . $asset->code . ' berhasil didaftarkan.');
    }

    /**
     * Ubah data aset.
     */
    public function update(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'acquisition_date' => 'required|date',
            'acquisition_value' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
            'unit' => 'required|string|max:50',
            'asset_group' => 'required|in:persediaan,tanah,bangunan,kendaraan,mesin_peralatan,aset_lainnya',
            'business_unit_id' => 'required|exists:business_units,id',
            'condition' => 'required|in:baik,rusak_ringan,rusak_berat',
            'description' => 'nullable|string|max:1000',
            'status' => 'required|in:active,released',
        ], [
            'name.required' => 'Nama aset wajib diisi.',
            'acquisition_date.required' => 'Tanggal perolehan wajib diisi.',
            'acquisition_value.required' => 'Harga perolehan wajib diisi.',
            'quantity.required' => 'Jumlah barang wajib diisi.',
            'unit.required' => 'Satuan barang wajib diisi.',
            'asset_group.required' => 'Kelompok aset wajib dipilih.',
            'business_unit_id.required' => 'Unit usaha wajib dipilih.',
            'condition.required' => 'Kondisi aset wajib dipilih.',
            'status.required' => 'Status aset wajib diisi.',
        ]);

        DB::transaction(function () use ($asset, $validated) {
            $oldAmount = (float)$asset->acquisition_value * (int)$asset->quantity;
            $newAmount = (float)$validated['acquisition_value'] * (int)$validated['quantity'];
            $diff = $newAmount - $oldAmount;

            $asset->update($validated);

            if ($asset->capital_transaction_id || $asset->expense_transaction_id) {
                // Tunai atau Hibah (mempunyai transaksi)
                if ($asset->capital_transaction_id) {
                    \App\Models\Transaction::where('id', $asset->capital_transaction_id)->update([
                        'amount' => $newAmount,
                        'transaction_date' => $validated['acquisition_date'],
                        'description' => "Penerimaan hibah/modal tambahan berupa aset " . $validated['name'] . " (" . $asset->code . ")",
                    ]);
                }
                if ($asset->expense_transaction_id) {
                    \App\Models\Transaction::where('id', $asset->expense_transaction_id)->update([
                        'amount' => $newAmount,
                        'transaction_date' => $validated['acquisition_date'],
                        'description' => "Pembelian/perolehan aset " . $validated['name'] . " (" . $asset->code . ")",
                    ]);
                }
            } else {
                // Aset bawaan (saldo_awal)
                // Update nilai Modal Awal di tabel balance_entries
                $year = \Carbon\Carbon::parse($validated['acquisition_date'])->year;
                $fiscalYear = FiscalYear::where('year', $year)->first();
                if ($fiscalYear) {
                    $entry = \App\Models\BalanceEntry::where('fiscal_year_id', $fiscalYear->id)->first();
                    if ($entry) {
                        $entry->increment('initial_capital_value', $diff);
                    }
                }
            }
        });

        // Audit log
        activity()
            ->causedBy(Auth::user())
            ->performedOn($asset)
            ->useLog('assets')
            ->log(sprintf('Mengubah data aset fisik %s - %s', $asset->code, $asset->name));

        return redirect()->route('assets.index')
            ->with('toast_success', 'Aset fisik ' . $asset->code . ' berhasil diperbarui.');
    }

    /**
     * Hapus aset.
     */
    public function destroy(Asset $asset)
    {
        $assetCode = $asset->code;
        $assetName = $asset->name;

        DB::transaction(function () use ($asset) {
            if ($asset->capital_transaction_id || $asset->expense_transaction_id) {
                if ($asset->capital_transaction_id) {
                    \App\Models\Transaction::where('id', $asset->capital_transaction_id)->delete();
                }
                if ($asset->expense_transaction_id) {
                    \App\Models\Transaction::where('id', $asset->expense_transaction_id)->delete();
                }
            } else {
                // Aset bawaan (saldo_awal)
                // Kurangi dari Modal Awal di tabel balance_entries
                $amount = (float)$asset->acquisition_value * (int)$asset->quantity;
                $year = \Carbon\Carbon::parse($asset->acquisition_date)->year;
                $fiscalYear = FiscalYear::where('year', $year)->first();
                if ($fiscalYear) {
                    $entry = \App\Models\BalanceEntry::where('fiscal_year_id', $fiscalYear->id)->first();
                    if ($entry) {
                        $entry->decrement('initial_capital_value', $amount);
                    }
                }
            }
            $asset->delete();
        });

        // Audit log
        activity()
            ->causedBy(Auth::user())
            ->useLog('assets')
            ->log(sprintf('Menghapus secara permanen aset fisik %s - %s', $assetCode, $assetName));

        return redirect()->route('assets.index')
            ->with('toast_success', 'Aset fisik ' . $assetCode . ' berhasil dihapus.');
    }

    /**
     * Helper untuk membuat transaksi perolehan aset otomatis.
     */
    private function createAutoTransaction($data)
    {
        $dateStr = \Carbon\Carbon::parse($data['transaction_date'])->format('dmY');
        $prefix = "TRX-{$dateStr}-";
        $lastTx = \App\Models\Transaction::where('transaction_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = 1;
        if ($lastTx) {
            $lastSerial = (int) substr($lastTx->transaction_number, -4);
            $nextNumber = $lastSerial + 1;
        }
        $transactionNumber = $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        return \App\Models\Transaction::create([
            'transaction_number' => $transactionNumber,
            'transaction_date' => $data['transaction_date'],
            'fiscal_year_id' => $data['fiscal_year_id'],
            'business_unit_id' => $data['business_unit_id'],
            'transaction_category_id' => $data['transaction_category_id'],
            'type' => $data['type'],
            'amount' => $data['amount'],
            'proof_number' => null,
            'recipient_payer_name' => $data['recipient_payer_name'] ?? 'Sistem',
            'description' => $data['description'],
            'note' => $data['note'] ?? 'Pencatatan otomatis dari modul perolehan aset fisik.',
            'creator_id' => Auth::id(),
            'status' => 'recorded',
        ]);
    }
}

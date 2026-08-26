<?php

namespace App\Http\Controllers;

use App\Models\BalanceEntry;
use App\Models\FiscalYear;
use App\Models\Asset;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BalanceController extends Controller
{
    /**
     * Tampilkan form pengisian saldo neraca aktif dan status keseimbangan.
     */
    public function index()
    {
        // 1. Dapatkan Tahun Buku Aktif / Reopened
        $fiscalYear = FiscalYear::where('status', 'active')
            ->orWhere('status', 'reopened')
            ->first();

        if (!$fiscalYear) {
            return view('master.balances.index', [
                'fiscalYear' => null,
                'entry' => null,
            ]);
        }

        // 2. Cari atau buat BalanceEntry untuk tahun buku aktif (dengan rollover dari tahun sebelumnya jika ada)
        $entry = BalanceEntry::where('fiscal_year_id', $fiscalYear->id)->first();
        if (!$entry) {
            $prevYear = FiscalYear::where('year', $fiscalYear->year - 1)->first();
            if ($prevYear) {
                $ending = $this->calculateEndingBalance($prevYear);
                $entry = BalanceEntry::create([
                    'fiscal_year_id' => $fiscalYear->id,
                    'as_of_date' => $fiscalYear->year . '-01-01',
                    'inventory_value' => $ending['inventory'],
                    'other_non_cash_assets_value' => $ending['other_assets'],
                    'liabilities_value' => $ending['liabilities'],
                    'initial_capital_value' => $ending['capital'],
                    'additional_capital_value' => 0,
                    'retained_earnings_value' => $ending['retained_earnings'],
                ]);

                // Buat transaksi kas awal untuk tahun buku baru berdasarkan sisa kas tahun lalu
                $businessUnit = \App\Models\BusinessUnit::where('status', 'active')->first() ?? \App\Models\BusinessUnit::first();
                $category = \App\Models\TransactionCategory::where('code', 'INC-CAPITAL')->first() ?? \App\Models\TransactionCategory::first();

                $dateStr = \Carbon\Carbon::parse($entry->as_of_date)->format('dmY');
                $transactionNumber = "TRX-{$dateStr}-0001";

                Transaction::create([
                    'transaction_number' => $transactionNumber,
                    'transaction_date' => $entry->as_of_date,
                    'fiscal_year_id' => $fiscalYear->id,
                    'business_unit_id' => $businessUnit ? $businessUnit->id : 1,
                    'transaction_category_id' => $category ? $category->id : 1,
                    'type' => 'income',
                    'amount' => $ending['cash'],
                    'recipient_payer_name' => 'Pemerintah Desa',
                    'description' => 'Penerimaan dana kas awal BUMDes',
                    'creator_id' => Auth::id() ?? 1,
                    'status' => 'recorded',
                ]);
            } else {
                $entry = BalanceEntry::create([
                    'fiscal_year_id' => $fiscalYear->id,
                    'as_of_date' => $fiscalYear->year . '-01-01',
                    'inventory_value' => 0,
                    'other_non_cash_assets_value' => 0,
                    'liabilities_value' => 0,
                    'initial_capital_value' => 0,
                    'additional_capital_value' => 0,
                    'retained_earnings_value' => 0,
                ]);
            }
        }

        // 3. Kalkulasi komponen neraca riil (real-time)
        // A. KAS BERSAMA: Kas Awal + Pemasukan Tahun Ini (tanpa kas awal) - Pengeluaran Tahun Ini
        $initialTx = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('description', 'Penerimaan dana kas awal BUMDes')
            ->first();
        $startingCash = $initialTx ? (float) $initialTx->amount : 0;

        $totalIncome = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'income')
            ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
            ->sum('amount');
        $totalExpense = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'expense')
            ->sum('amount');
        $cashBalance = $startingCash + $totalIncome - $totalExpense;

        // B. ASET TETAP FISIK: Harga perolehan aset yang statusnya aktif
        $fixedAssetsValue = Asset::where('status', 'active')->sum('acquisition_value');

        // C. PERSEDIAAN BARANG: Dari BalanceEntry
        $inventoryValue = (float) $entry->inventory_value;

        // D. PIUTANG & ASET NON-KAS LAIN: Dari BalanceEntry
        $otherAssetsValue = (float) $entry->other_non_cash_assets_value;

        // TOTAL AKTIVA (Aset)
        $totalAssets = $cashBalance + $fixedAssetsValue + $inventoryValue + $otherAssetsValue;

        // E. KEWAJIBAN (Utang): dihitung secara dinamis dari saldo awal + transaksi kategori liability_addition - liability_reduction
        $liabilityAddition = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'income')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'liability_addition');
            })
            ->sum('amount');
        $liabilityReduction = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'expense')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'liability_reduction');
            })
            ->sum('amount');
        $liabilitiesValue = (float) $entry->liabilities_value + $liabilityAddition - $liabilityReduction;

        // F. MODAL: Modal Awal + Modal Penyertaan Tambahan Dinamis
        $initialCapital = (float) $entry->initial_capital_value;
        $dynamicCapitalAdditions = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'income')
            ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'capital_addition');
            })
            ->sum('amount');
        $additionalCapital = (float) $entry->additional_capital_value + $dynamicCapitalAdditions;
        $totalCapital = $initialCapital + $additionalCapital;

        // G. LABA DITAHAN: Laba ditahan dari tahun buku sebelumnya
        $retainedEarnings = (float) $entry->retained_earnings_value;

        // H. LABA RUGI BERJALAN: Total pemasukan operasional - total pengeluaran operasional
        $yearIncome = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'income')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['capital_addition', 'liability_addition']);
            })
            ->sum('amount');
        $yearExpense = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'expense')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['asset_acquisition', 'liability_reduction']);
            })
            ->sum('amount');
        $currentNetIncome = $yearIncome - $yearExpense;

        // TOTAL PASIVA (Kewajiban & Modal)
        $totalLiabilitiesEquity = $liabilitiesValue + $totalCapital + $retainedEarnings + $currentNetIncome;

        // SELISIH NERACA
        $discrepancy = $totalAssets - $totalLiabilitiesEquity;

        // CHECK OTHER TRANSACTIONS FOR SAFETY LOCK
        $hasOtherTransactions = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
            ->exists();

        $hasPreviousYear = FiscalYear::where('year', $fiscalYear->year - 1)->exists();

        return view('master.balances.index', compact(
            'fiscalYear',
            'entry',
            'cashBalance',
            'fixedAssetsValue',
            'inventoryValue',
            'otherAssetsValue',
            'totalAssets',
            'liabilitiesValue',
            'totalCapital',
            'retainedEarnings',
            'currentNetIncome',
            'totalLiabilitiesEquity',
            'discrepancy',
            'additionalCapital',
            'liabilityAddition',
            'liabilityReduction',
            'dynamicCapitalAdditions',
            'hasOtherTransactions',
            'hasPreviousYear'
        ));
    }

    /**
     * Update saldo non-kas neraca.
     */
    public function update(Request $request, $id)
    {
        $entry = BalanceEntry::findOrFail($id);

        // Otorisasi role: Hanya Super Admin / Direktur / Bendahara (diatur di middleware routes, check role super-admin disini)
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Aksi ditolak! Hanya Super Admin yang dapat mengubah saldo neraca.');
        }

        // Cek apakah sudah ada transaksi operasional tercatat (Safety Lock)
        $hasOtherTransactions = Transaction::where('fiscal_year_id', $entry->fiscal_year_id)
            ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
            ->exists();

        if ($hasOtherTransactions) {
            return redirect()->route('balances.index')
                ->with('toast_error', 'Saldo awal tidak dapat diubah karena sudah terdapat transaksi operasional tercatat pada tahun buku ini.');
        }

        $validated = $request->validate([
            'as_of_date' => 'required|date',
            'cash_value' => 'required|numeric|min:0',
            'inventory_value' => 'required|numeric|min:0',
            'other_non_cash_assets_value' => 'required|numeric|min:0',
            'liabilities_value' => 'required|numeric|min:0',
            'initial_capital_value' => 'required|numeric|min:0',
            'additional_capital_value' => 'required|numeric|min:0',
        ], [
            'as_of_date.required' => 'Tanggal laporan wajib diisi.',
            'cash_value.required' => 'Nilai uang sekarang wajib diisi.',
            'inventory_value.required' => 'Nilai persediaan wajib diisi.',
            'other_non_cash_assets_value.required' => 'Nilai piutang/non-kas wajib diisi.',
            'liabilities_value.required' => 'Nilai utang wajib diisi.',
            'initial_capital_value.required' => 'Nilai modal awal wajib diisi.',
            'additional_capital_value.required' => 'Nilai modal tambahan wajib diisi.',
        ]);

        $txDate = \Carbon\Carbon::parse($validated['as_of_date']);
        $startYear = $txDate->year;
        $activeYear = (int) $entry->fiscalYear->year;

        if ($startYear > $activeYear) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'as_of_date' => "Tahun pada tanggal setoran modal pertama tidak boleh melebihi tahun buku aktif ({$activeYear}).",
            ]);
        }

        // Jalankan rollover berantai dalam satu transaksi database
        \Illuminate\Support\Facades\DB::transaction(function() use ($entry, $validated, $startYear, $activeYear) {
            $cashValue = (float) $validated['cash_value'];
            $inventoryValue = (float) $validated['inventory_value'];
            $otherAssetsValue = (float) $validated['other_non_cash_assets_value'];
            $liabilitiesValue = (float) $validated['liabilities_value'];
            $initialCapitalValue = (float) $validated['initial_capital_value'];
            $additionalCapitalValue = (float) $validated['additional_capital_value'];

            // Loop untuk setiap tahun dari startYear sampai activeYear
            for ($y = $startYear; $y <= $activeYear; $y++) {
                // Cari atau buat Tahun Buku
                $fy = FiscalYear::where('year', $y)->first();
                if (!$fy) {
                    $fy = FiscalYear::create([
                        'year' => $y,
                        'status' => 'closed',
                        'closed_at' => now(),
                    ]);
                } else {
                    // Paksa tutup tahun jika merupakan tahun perantara (di bawah tahun aktif)
                    if ($y < $activeYear && $fy->status !== 'closed') {
                        $fy->update([
                            'status' => 'closed',
                            'closed_at' => now(),
                        ]);
                    }
                }

                // Cari atau buat BalanceEntry untuk tahun $y
                $yEntry = BalanceEntry::where('fiscal_year_id', $fy->id)->first();
                if (!$yEntry) {
                    $yEntry = new BalanceEntry();
                    $yEntry->fiscal_year_id = $fy->id;
                }

                if ($y === $startYear) {
                    // Tahun awal pendirian: isi sesuai inputan form langsung
                    $yEntry->as_of_date = $validated['as_of_date'];
                    $yEntry->inventory_value = $inventoryValue;
                    $yEntry->other_non_cash_assets_value = $otherAssetsValue;
                    $yEntry->liabilities_value = $liabilitiesValue;
                    $yEntry->initial_capital_value = $initialCapitalValue;
                    $yEntry->additional_capital_value = $additionalCapitalValue;
                    
                    // Simpan/update transaksi modal awal
                    $this->createOrUpdateStartingCashTx($fy->id, $validated['as_of_date'], $cashValue);
                } else {
                    // Tahun perantara/aktif: ambil penutupan dari tahun sebelumnya
                    $prevFy = FiscalYear::where('year', $y - 1)->first();
                    $ending = $this->calculateEndingBalance($prevFy);

                    $yEntry->as_of_date = $y . '-01-01';
                    $yEntry->inventory_value = $ending['inventory'];
                    $yEntry->other_non_cash_assets_value = $ending['other_assets'];
                    $yEntry->liabilities_value = $ending['liabilities'];
                    $yEntry->initial_capital_value = $ending['capital'];
                    $yEntry->additional_capital_value = 0;
                    
                    // Simpan/update transaksi modal awal
                    $this->createOrUpdateStartingCashTx($fy->id, $y . '-01-01', $ending['cash']);
                }

                // Hitung laba ditahan agar neraca seimbang
                $yEntry->retained_earnings_value = $this->calculateRetainedEarningsForEntry($yEntry);
                $yEntry->save();
            }
        });

        // Audit log
        activity()
            ->causedBy(Auth::user())
            ->performedOn($entry)
            ->useLog('balances')
            ->log('Memperbarui data saldo awal neraca (cascade rollover) dari tahun pendirian ' . $startYear . ' sampai ' . $activeYear);

        return redirect()->route('balances.index')
            ->with('toast_success', 'Saldo awal neraca dan rentang tahun perantara berhasil diperbarui.');
    }

    /**
     * Hitung sisa saldo akhir dari tahun buku yang ditentukan.
     */
    private function calculateEndingBalance(FiscalYear $fiscalYear)
    {
        $entry = BalanceEntry::where('fiscal_year_id', $fiscalYear->id)->first();
        if (!$entry) {
            return [
                'cash' => 0,
                'inventory' => 0,
                'other_assets' => 0,
                'liabilities' => 0,
                'capital' => 0,
                'retained_earnings' => 0,
            ];
        }

        // 1. Kas Akhir = Total Pemasukan - Total Pengeluaran
        $totalIncome = Transaction::where('fiscal_year_id', $fiscalYear->id)->where('type', 'income')->sum('amount');
        $totalExpense = Transaction::where('fiscal_year_id', $fiscalYear->id)->where('type', 'expense')->sum('amount');
        $endingCash = $totalIncome - $totalExpense;

        // 2. Persediaan
        $endingInventory = (float) $entry->inventory_value;

        // 3. Piutang & Aset Non-Kas Lain
        $endingOtherAssets = (float) $entry->other_non_cash_assets_value;

        // 4. Kewajiban / Utang Akhir
        $liabilityAddition = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'income')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'liability_addition');
            })
            ->sum('amount');
        $liabilityReduction = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'expense')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'liability_reduction');
            })
            ->sum('amount');
        $endingLiabilities = (float) $entry->liabilities_value + $liabilityAddition - $liabilityReduction;

        // 5. Modal Akhir
        $dynamicCapitalAdditions = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'income')
            ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'capital_addition');
            })
            ->sum('amount');
        $endingCapital = (float) $entry->initial_capital_value + (float) $entry->additional_capital_value + $dynamicCapitalAdditions;

        // 6. Laba Ditahan Akhir = Laba Ditahan Awal + Laba Rugi Berjalan
        $yearIncome = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'income')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['capital_addition', 'liability_addition']);
            })
            ->sum('amount');
        $yearExpense = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('type', 'expense')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['asset_acquisition', 'liability_reduction']);
            })
            ->sum('amount');
        $netIncome = $yearIncome - $yearExpense;
        $endingRetainedEarnings = (float) $entry->retained_earnings_value + $netIncome;

        return [
            'cash' => $endingCash,
            'inventory' => $endingInventory,
            'other_assets' => $endingOtherAssets,
            'liabilities' => $endingLiabilities,
            'capital' => $endingCapital,
            'retained_earnings' => $endingRetainedEarnings,
        ];
    }

    /**
     * Tarik saldo awal dari saldo penutupan tahun buku sebelumnya (Rollover / Metode B).
     */
    public function syncFromPreviousYear(Request $request, $id)
    {
        $entry = BalanceEntry::findOrFail($id);
        $fiscalYear = $entry->fiscalYear;

        // Otorisasi role: Hanya Super Admin
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Aksi ditolak! Hanya Super Admin yang dapat sinkronisasi saldo.');
        }

        // Cek Safety Lock
        $hasOtherTransactions = Transaction::where('fiscal_year_id', $fiscalYear->id)
            ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
            ->exists();

        if ($hasOtherTransactions) {
            return redirect()->route('balances.index')
                ->with('toast_error', 'Sinkronisasi ditolak karena sudah terdapat transaksi operasional tercatat pada periode ini.');
        }

        $prevYear = FiscalYear::where('year', $fiscalYear->year - 1)->first();
        if (!$prevYear) {
            return redirect()->route('balances.index')
                ->with('toast_error', 'Tahun buku sebelumnya tidak ditemukan.');
        }

        $this->syncStartingBalanceFromPrevious($entry, $prevYear);

        return redirect()->route('balances.index')
            ->with('toast_success', 'Berhasil sinkronisasi saldo awal dari penutupan tahun buku ' . $prevYear->year);
    }

    /**
     * Sinkronisasikan saldo awal suatu BalanceEntry menggunakan saldo akhir dari tahun sebelumnya.
     * Dapat dipanggil secara eksternal saat proses Tutup Buku.
     */
    public function syncStartingBalanceFromPrevious(BalanceEntry $entry, FiscalYear $prevYear)
    {
        $ending = $this->calculateEndingBalance($prevYear);

        // Update Balance Entry
        $entry->update([
            'inventory_value' => $ending['inventory'],
            'other_non_cash_assets_value' => $ending['other_assets'],
            'liabilities_value' => $ending['liabilities'],
            'initial_capital_value' => $ending['capital'],
            'additional_capital_value' => 0,
            'retained_earnings_value' => $ending['retained_earnings'],
        ]);

        // Update or create initial transaction
        $this->createOrUpdateStartingCashTx($entry->fiscal_year_id, $entry->as_of_date, $ending['cash']);
    }

    /**
     * Buat atau perbarui transaksi kas awal BUMDes untuk tahun tertentu.
     */
    private function createOrUpdateStartingCashTx($fiscalYearId, $date, $amount)
    {
        $initialTx = Transaction::where('fiscal_year_id', $fiscalYearId)
            ->where('description', 'Penerimaan dana kas awal BUMDes')
            ->first();

        if ($initialTx) {
            $initialTx->update([
                'amount' => $amount,
                'transaction_date' => $date,
            ]);
        } else {
            $businessUnit = \App\Models\BusinessUnit::where('status', 'active')->first() ?? \App\Models\BusinessUnit::first();
            $category = \App\Models\TransactionCategory::where('code', 'INC-CAPITAL')->first() ?? \App\Models\TransactionCategory::first();
            $dateStr = \Carbon\Carbon::parse($date)->format('dmY');
            Transaction::create([
                'transaction_number' => "TRX-{$dateStr}-0001",
                'transaction_date' => $date,
                'fiscal_year_id' => $fiscalYearId,
                'business_unit_id' => $businessUnit ? $businessUnit->id : 1,
                'transaction_category_id' => $category ? $category->id : 1,
                'type' => 'income',
                'amount' => $amount,
                'recipient_payer_name' => 'Pemerintah Desa',
                'description' => 'Penerimaan dana kas awal BUMDes',
                'creator_id' => Auth::id() ?? 1,
                'status' => 'recorded',
            ]);
        }
    }

    /**
     * Hitung nilai Laba/Rugi Ditahan agar Aktiva dan Pasiva seimbang pada BalanceEntry tertentu.
     */
    private function calculateRetainedEarningsForEntry(BalanceEntry $entry)
    {
        // 1. Kas
        $totalIncome = Transaction::where('fiscal_year_id', $entry->fiscal_year_id)->where('type', 'income')->sum('amount');
        $totalExpense = Transaction::where('fiscal_year_id', $entry->fiscal_year_id)->where('type', 'expense')->sum('amount');
        $cashBalance = $totalIncome - $totalExpense;

        // 2. Aset Tetap
        $fixedAssetsValue = Asset::where('status', 'active')->sum('acquisition_value');

        // 3. Aset Lain
        $inventoryValue = (float) $entry->inventory_value;
        $otherAssetsValue = (float) $entry->other_non_cash_assets_value;
        $totalAssets = $cashBalance + $fixedAssetsValue + $inventoryValue + $otherAssetsValue;

        // 4. Utang
        $liabilityAddition = Transaction::where('fiscal_year_id', $entry->fiscal_year_id)
            ->where('type', 'income')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'liability_addition');
            })
            ->sum('amount');
        $liabilityReduction = Transaction::where('fiscal_year_id', $entry->fiscal_year_id)
            ->where('type', 'expense')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'liability_reduction');
            })
            ->sum('amount');
        $liabilitiesValue = (float) $entry->liabilities_value + $liabilityAddition - $liabilityReduction;

        // 5. Modal
        $dynamicCapitalAdditions = Transaction::where('fiscal_year_id', $entry->fiscal_year_id)
            ->where('type', 'income')
            ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'capital_addition');
            })
            ->sum('amount');
        $totalCapital = (float) $entry->initial_capital_value + (float) $entry->additional_capital_value + $dynamicCapitalAdditions;

        // 6. Laba Tahun Berjalan
        $yearIncome = Transaction::where('fiscal_year_id', $entry->fiscal_year_id)
            ->where('type', 'income')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['capital_addition', 'liability_addition']);
            })
            ->sum('amount');
        $yearExpense = Transaction::where('fiscal_year_id', $entry->fiscal_year_id)
            ->where('type', 'expense')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['asset_acquisition', 'liability_reduction']);
            })
            ->sum('amount');
        $currentNetIncome = $yearIncome - $yearExpense;

        return $totalAssets - $liabilitiesValue - $totalCapital - $currentNetIncome;
    }
}

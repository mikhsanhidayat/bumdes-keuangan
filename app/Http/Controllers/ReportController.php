<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\BusinessUnit;
use App\Models\FiscalYear;
use App\Models\BalanceEntry;
use App\Models\Asset;
use App\Models\BumdesProfile;
use App\Models\CorrectionRelation;
use App\Exports\GeneralViewExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * Helper to convert storage image to base64 for reliable dompdf rendering.
     */
    private function imageToBase64($path)
    {
        if (!$path) {
            return null;
        }

        // Try private path
        $fullPath = storage_path('app/private/' . $path);
        if (!file_exists($fullPath)) {
            // Try public path
            $fullPath = storage_path('app/public/' . $path);
            if (!file_exists($fullPath)) {
                // Try direct storage path
                $fullPath = storage_path($path);
                if (!file_exists($fullPath)) {
                    return null;
                }
            }
        }

        $type = pathinfo($fullPath, PATHINFO_EXTENSION);
        $data = @file_get_contents($fullPath);
        if (!$data) {
            return null;
        }
        return 'data:image/' . $type . ';base64,' . base64_encode($data);
    }

    /**
     * Buku Kas Harian (dengan Saldo Berjalan)
     */
    public function cashBook(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        $businessUnitId = $request->input('business_unit_id');

        // Calculate starting balance before start_date in the active year
        $year = Carbon::parse($startDate)->year;
        $fiscalYear = FiscalYear::where('year', $year)->first();
        $fiscalYearId = $fiscalYear ? $fiscalYear->id : null;

        $incomeBeforeQuery = Transaction::where('transaction_date', '<', $startDate)->where('type', 'income');
        $expenseBeforeQuery = Transaction::where('transaction_date', '<', $startDate)->where('type', 'expense');

        if ($fiscalYearId) {
            $incomeBeforeQuery->where('fiscal_year_id', $fiscalYearId);
            $expenseBeforeQuery->where('fiscal_year_id', $fiscalYearId);
        }

        if ($businessUnitId) {
            $incomeBeforeQuery->where('business_unit_id', $businessUnitId);
            $expenseBeforeQuery->where('business_unit_id', $businessUnitId);
        }

        $startingBalance = $incomeBeforeQuery->sum('amount') - $expenseBeforeQuery->sum('amount');

        // Query transactions in date range
        $query = Transaction::with(['businessUnit', 'transactionCategory'])
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc');

        if ($businessUnitId) {
            $query->where('business_unit_id', $businessUnitId);
        }

        $transactions = $query->get();

        // Calculate running balance for each row
        $running = $startingBalance;
        foreach ($transactions as $trx) {
            if ($trx->type === 'income') {
                $running += $trx->amount;
            } else {
                $running -= $trx->amount;
            }
            $trx->running_balance = $running;
        }

        $selectedUnit = $businessUnitId ? BusinessUnit::find($businessUnitId) : null;
        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();
        $profile = BumdesProfile::first();
        $logoBase64 = $profile ? $this->imageToBase64($profile->logo_path) : null;
        $sigBase64 = $profile ? $this->imageToBase64($profile->signature_path) : null;

        $data = compact(
            'transactions', 'startingBalance', 'startDate', 'endDate',
            'businessUnitId', 'selectedUnit', 'businessUnits', 'profile',
            'logoBase64', 'sigBase64'
        );

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf.cash-book', $data)->setPaper('a4', 'landscape');
            return $pdf->download('Buku_Kas_Harian_' . $startDate . '_to_' . $endDate . '.pdf');
        }

        if ($request->input('format') === 'excel') {
            $data['isExcel'] = true;
            return Excel::download(new GeneralViewExport('reports.pdf.cash-book', $data), 'Buku_Kas_Harian_' . $startDate . '_to_' . $endDate . '.xlsx');
        }

        return view('reports.cash-book', $data);
    }

    /**
     * Rekap Bulanan
     */
    public function monthlyRecap(Request $request)
    {
        $activeYear = FiscalYear::where('status', 'active')->orWhere('status', 'reopened')->first();
        $year = $request->input('year', $activeYear ? $activeYear->year : Carbon::now()->year);
        $businessUnitId = $request->input('business_unit_id');

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $monthExpr = $isSqlite ? 'strftime("%m", transaction_date)' : 'MONTH(transaction_date)';

        $incomeQuery = Transaction::whereYear('transaction_date', $year)->where('type', 'income');
        $expenseQuery = Transaction::whereYear('transaction_date', $year)->where('type', 'expense');

        if ($businessUnitId) {
            $incomeQuery->where('business_unit_id', $businessUnitId);
            $expenseQuery->where('business_unit_id', $businessUnitId);
        }

        $incomes = $incomeQuery->selectRaw("{$monthExpr} as month, sum(amount) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        $expenses = $expenseQuery->selectRaw("{$monthExpr} as month, sum(amount) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        $months = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];

        $recap = [];
        $totalIncome = 0;
        $totalExpense = 0;

        foreach ($months as $num => $name) {
            // Handle integer vs string keys depending on DB driver return type
            $incVal = (float) ($incomes[$num] ?? ($incomes[(int)$num] ?? 0));
            $expVal = (float) ($expenses[$num] ?? ($expenses[(int)$num] ?? 0));
            
            $recap[] = [
                'num' => $num,
                'name' => $name,
                'income' => $incVal,
                'expense' => $expVal,
                'surplus' => $incVal - $expVal
            ];

            $totalIncome += $incVal;
            $totalExpense += $expVal;
        }

        $selectedUnit = $businessUnitId ? BusinessUnit::find($businessUnitId) : null;
        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();
        $fiscalYears = FiscalYear::orderBy('year', 'desc')->get();
        $profile = BumdesProfile::first();
        $logoBase64 = $profile ? $this->imageToBase64($profile->logo_path) : null;
        $sigBase64 = $profile ? $this->imageToBase64($profile->signature_path) : null;

        $data = compact(
            'recap', 'year', 'totalIncome', 'totalExpense', 'businessUnitId',
            'selectedUnit', 'businessUnits', 'fiscalYears', 'profile',
            'logoBase64', 'sigBase64'
        );

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf.monthly-recap', $data)->setPaper('a4', 'portrait');
            return $pdf->download('Rekap_Bulanan_' . $year . '.pdf');
        }

        if ($request->input('format') === 'excel') {
            $data['isExcel'] = true;
            return Excel::download(new GeneralViewExport('reports.pdf.monthly-recap', $data), 'Rekap_Bulanan_' . $year . '.xlsx');
        }

        return view('reports.monthly-recap', $data);
    }

    /**
     * Rekap Tahunan
     */
    public function yearlyRecap(Request $request)
    {
        $businessUnitId = $request->input('business_unit_id');

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $yearExpr = $isSqlite ? 'strftime("%Y", transaction_date)' : 'YEAR(transaction_date)';

        $incomeQuery = Transaction::where('type', 'income');
        $expenseQuery = Transaction::where('type', 'expense');

        if ($businessUnitId) {
            $incomeQuery->where('business_unit_id', $businessUnitId);
            $expenseQuery->where('business_unit_id', $businessUnitId);
        }

        $incomes = $incomeQuery->selectRaw("{$yearExpr} as year, sum(amount) as total")
            ->groupBy('year')
            ->pluck('total', 'year');

        $expenses = $expenseQuery->selectRaw("{$yearExpr} as year, sum(amount) as total")
            ->groupBy('year')
            ->pluck('total', 'year');

        $years = collect($incomes->keys()->merge($expenses->keys()))->unique()->sort()->values();

        $recap = [];
        $grandTotalIncome = 0;
        $grandTotalExpense = 0;

        foreach ($years as $yr) {
            $incVal = (float) ($incomes[$yr] ?? 0);
            $expVal = (float) ($expenses[$yr] ?? 0);
            $recap[] = [
                'year' => $yr,
                'income' => $incVal,
                'expense' => $expVal,
                'surplus' => $incVal - $expVal
            ];
            $grandTotalIncome += $incVal;
            $grandTotalExpense += $expVal;
        }

        $selectedUnit = $businessUnitId ? BusinessUnit::find($businessUnitId) : null;
        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();
        $profile = BumdesProfile::first();
        $logoBase64 = $profile ? $this->imageToBase64($profile->logo_path) : null;
        $sigBase64 = $profile ? $this->imageToBase64($profile->signature_path) : null;

        $data = compact(
            'recap', 'grandTotalIncome', 'grandTotalExpense', 'businessUnitId',
            'selectedUnit', 'businessUnits', 'profile', 'logoBase64', 'sigBase64'
        );

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf.yearly-recap', $data)->setPaper('a4', 'portrait');
            return $pdf->download('Rekap_Tahunan_BUMDes.pdf');
        }

        if ($request->input('format') === 'excel') {
            $data['isExcel'] = true;
            return Excel::download(new GeneralViewExport('reports.pdf.yearly-recap', $data), 'Rekap_Tahunan_BUMDes.xlsx');
        }

        return view('reports.yearly-recap', $data);
    }

    /**
     * Laporan Laba Rugi Sederhana (Isolasi Non-Modal & Non-Aset Tetap)
     */
    public function profitLoss(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfYear()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        $businessUnitId = $request->input('business_unit_id');

        // Income categories (excluding capital additions classification)
        $incomesQuery = DB::table('transactions')
            ->join('transaction_categories', 'transactions.transaction_category_id', '=', 'transaction_categories.id')
            ->where('transactions.type', 'income')
            ->whereNotIn('transaction_categories.classification', ['capital_addition', 'liability_addition'])
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->select('transaction_categories.name as category_name', DB::raw('sum(transactions.amount) as total'))
            ->groupBy('category_name');

        // Expense categories (excluding asset acquisition classification)
        $expensesQuery = DB::table('transactions')
            ->join('transaction_categories', 'transactions.transaction_category_id', '=', 'transaction_categories.id')
            ->where('transactions.type', 'expense')
            ->whereNotIn('transaction_categories.classification', ['asset_acquisition', 'liability_reduction'])
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->select('transaction_categories.name as category_name', DB::raw('sum(transactions.amount) as total'))
            ->groupBy('category_name');

        if ($businessUnitId) {
            $incomesQuery->where('transactions.business_unit_id', $businessUnitId);
            $expensesQuery->where('transactions.business_unit_id', $businessUnitId);
        }

        $incomes = $incomesQuery->get();
        $expenses = $expensesQuery->get();

        $totalIncome = $incomes->sum('total');
        $totalExpense = $expenses->sum('total');
        $netProfit = $totalIncome - $totalExpense;

        $selectedUnit = $businessUnitId ? BusinessUnit::find($businessUnitId) : null;
        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();
        $profile = BumdesProfile::first();
        $logoBase64 = $profile ? $this->imageToBase64($profile->logo_path) : null;
        $sigBase64 = $profile ? $this->imageToBase64($profile->signature_path) : null;

        $data = compact(
            'incomes', 'expenses', 'totalIncome', 'totalExpense', 'netProfit',
            'startDate', 'endDate', 'businessUnitId', 'selectedUnit',
            'businessUnits', 'profile', 'logoBase64', 'sigBase64'
        );

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf.profit-loss', $data)->setPaper('a4', 'portrait');
            return $pdf->download('Laporan_Laba_Rugi_' . $startDate . '_to_' . $endDate . '.pdf');
        }

        if ($request->input('format') === 'excel') {
            $data['isExcel'] = true;
            return Excel::download(new GeneralViewExport('reports.pdf.profit-loss', $data), 'Laporan_Laba_Rugi_' . $startDate . '_to_' . $endDate . '.xlsx');
        }

        return view('reports.profit-loss', $data);
    }

    /**
     * Laporan Arus Kas Sederhana (Operating, Investing, Financing)
     */
    public function cashFlow(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        $businessUnitId = $request->input('business_unit_id');

        // 1. Hitung Saldo Kas Awal (Sebelum start_date pada tahun buku aktif)
        $year = Carbon::parse($startDate)->year;
        $fiscalYear = FiscalYear::where('year', $year)->first();
        $fiscalYearId = $fiscalYear ? $fiscalYear->id : null;

        $startingIncomeQuery = Transaction::where('transaction_date', '<', $startDate)->where('type', 'income');
        $startingExpenseQuery = Transaction::where('transaction_date', '<', $startDate)->where('type', 'expense');

        if ($fiscalYearId) {
            $startingIncomeQuery->where('fiscal_year_id', $fiscalYearId);
            $startingExpenseQuery->where('fiscal_year_id', $fiscalYearId);
        }

        if ($businessUnitId) {
            $startingIncomeQuery->where('business_unit_id', $businessUnitId);
            $startingExpenseQuery->where('business_unit_id', $businessUnitId);
        }

        $startingCash = $startingIncomeQuery->sum('amount') - $startingExpenseQuery->sum('amount');

        // 2. A. AKTIVITAS OPERASIONAL
        // Pemasukan Operasional: type = income, classification NOT IN ('capital_addition', 'liability_addition')
        $operatingInflows = DB::table('transactions')
            ->join('transaction_categories', 'transactions.transaction_category_id', '=', 'transaction_categories.id')
            ->where('transactions.type', 'income')
            ->whereNotIn('transaction_categories.classification', ['capital_addition', 'liability_addition'])
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->when($businessUnitId, function($q) use ($businessUnitId) {
                $q->where('transactions.business_unit_id', $businessUnitId);
            })
            ->select('transaction_categories.name as category_name', 'transaction_categories.code as category_code', DB::raw('sum(transactions.amount) as total'))
            ->groupBy('category_name', 'category_code')
            ->get();

        // Pengeluaran Operasional: type = expense, classification NOT IN ('asset_acquisition', 'liability_reduction')
        $operatingOutflows = DB::table('transactions')
            ->join('transaction_categories', 'transactions.transaction_category_id', '=', 'transaction_categories.id')
            ->where('transactions.type', 'expense')
            ->whereNotIn('transaction_categories.classification', ['asset_acquisition', 'liability_reduction'])
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->when($businessUnitId, function($q) use ($businessUnitId) {
                $q->where('transactions.business_unit_id', $businessUnitId);
            })
            ->select('transaction_categories.name as category_name', 'transaction_categories.code as category_code', DB::raw('sum(transactions.amount) as total'))
            ->groupBy('category_name', 'category_code')
            ->get();

        // 3. B. AKTIVITAS INVESTASI
        // Pemasukan Investasi: (Tidak ada classification khusus di MVP, tapi kita sediakan query kosong/terstruktur jika ada)
        $investingInflows = DB::table('transactions')
            ->join('transaction_categories', 'transactions.transaction_category_id', '=', 'transaction_categories.id')
            ->where('transactions.type', 'income')
            ->where('transaction_categories.classification', 'asset_disposal')
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->when($businessUnitId, function($q) use ($businessUnitId) {
                $q->where('transactions.business_unit_id', $businessUnitId);
            })
            ->select('transaction_categories.name as category_name', 'transaction_categories.code as category_code', DB::raw('sum(transactions.amount) as total'))
            ->groupBy('category_name', 'category_code')
            ->get();

        // Pengeluaran Investasi: type = expense, classification = asset_acquisition
        $investingOutflows = DB::table('transactions')
            ->join('transaction_categories', 'transactions.transaction_category_id', '=', 'transaction_categories.id')
            ->where('transactions.type', 'expense')
            ->where('transaction_categories.classification', 'asset_acquisition')
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->when($businessUnitId, function($q) use ($businessUnitId) {
                $q->where('transactions.business_unit_id', $businessUnitId);
            })
            ->select('transaction_categories.name as category_name', 'transaction_categories.code as category_code', DB::raw('sum(transactions.amount) as total'))
            ->groupBy('category_name', 'category_code')
            ->get();

        // 4. C. AKTIVITAS PENDANAAN
        // Pemasukan Pendanaan: type = income, classification IN ('capital_addition', 'liability_addition')
        $financingInflows = DB::table('transactions')
            ->join('transaction_categories', 'transactions.transaction_category_id', '=', 'transaction_categories.id')
            ->where('transactions.type', 'income')
            ->whereIn('transaction_categories.classification', ['capital_addition', 'liability_addition'])
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->when($businessUnitId, function($q) use ($businessUnitId) {
                $q->where('transactions.business_unit_id', $businessUnitId);
            })
            ->select('transaction_categories.name as category_name', 'transaction_categories.code as category_code', DB::raw('sum(transactions.amount) as total'))
            ->groupBy('category_name', 'category_code')
            ->get();

        // Pengeluaran Pendanaan: type = expense, classification = liability_reduction
        $financingOutflows = DB::table('transactions')
            ->join('transaction_categories', 'transactions.transaction_category_id', '=', 'transaction_categories.id')
            ->where('transactions.type', 'expense')
            ->where('transaction_categories.classification', 'liability_reduction')
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->when($businessUnitId, function($q) use ($businessUnitId) {
                $q->where('transactions.business_unit_id', $businessUnitId);
            })
            ->select('transaction_categories.name as category_name', 'transaction_categories.code as category_code', DB::raw('sum(transactions.amount) as total'))
            ->groupBy('category_name', 'category_code')
            ->get();

        // Hitung Total
        $totalOperatingInflows = $operatingInflows->sum('total');
        $totalOperatingOutflows = $operatingOutflows->sum('total');
        $netOperatingCash = $totalOperatingInflows - $totalOperatingOutflows;

        $totalInvestingInflows = $investingInflows->sum('total');
        $totalInvestingOutflows = $investingOutflows->sum('total');
        $netInvestingCash = $totalInvestingInflows - $totalInvestingOutflows;

        $totalFinancingInflows = $financingInflows->sum('total');
        $totalFinancingOutflows = $financingOutflows->sum('total');
        $netFinancingCash = $totalFinancingInflows - $totalFinancingOutflows;

        $netIncreaseDecrease = $netOperatingCash + $netInvestingCash + $netFinancingCash;
        $endingCash = $startingCash + $netIncreaseDecrease;

        $selectedUnit = $businessUnitId ? BusinessUnit::find($businessUnitId) : null;
        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();
        $profile = BumdesProfile::first();
        $logoBase64 = $profile ? $this->imageToBase64($profile->logo_path) : null;
        $sigBase64 = $profile ? $this->imageToBase64($profile->signature_path) : null;

        $data = compact(
            'startDate', 'endDate', 'businessUnitId', 'selectedUnit', 'businessUnits',
            'profile', 'logoBase64', 'sigBase64', 'startingCash',
            'operatingInflows', 'operatingOutflows', 'totalOperatingInflows', 'totalOperatingOutflows', 'netOperatingCash',
            'investingInflows', 'investingOutflows', 'totalInvestingInflows', 'totalInvestingOutflows', 'netInvestingCash',
            'financingInflows', 'financingOutflows', 'totalFinancingInflows', 'totalFinancingOutflows', 'netFinancingCash',
            'netIncreaseDecrease', 'endingCash'
        );

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf.cash-flow', $data)->setPaper('a4', 'portrait');
            return $pdf->download('Laporan_Arus_Kas_' . $startDate . '_to_' . $endDate . '.pdf');
        }

        if ($request->input('format') === 'excel') {
            $data['isExcel'] = true;
            return Excel::download(new GeneralViewExport('reports.pdf.cash-flow', $data), 'Laporan_Arus_Kas_' . $startDate . '_to_' . $endDate . '.xlsx');
        }

        return view('reports.cash-flow', $data);
    }

    /**
     * Neraca Sederhana
     */
    public function balanceSheet(Request $request)
    {
        $asOfDate = $request->input('as_of_date', Carbon::now()->toDateString());
        $year = Carbon::parse($asOfDate)->year;

        // Find fiscal year matching asOfDate
        $fiscalYear = FiscalYear::where('year', $year)->first();
        if (!$fiscalYear) {
            $fiscalYear = FiscalYear::orderBy('year', 'desc')->first();
        }

        $entry = $fiscalYear ? BalanceEntry::where('fiscal_year_id', $fiscalYear->id)->first() : null;

        // A. AKTIVA
        // 1. Kas Bersama: Kas Awal + Pemasukan Tahun Ini (tanpa kas awal) - Pengeluaran Tahun Ini sampai tanggal asOfDate
        $startingCash = 0;
        $cashIncome = 0;
        $cashExpense = 0;
        if ($fiscalYear) {
            $initialTx = Transaction::where('fiscal_year_id', $fiscalYear->id)
                ->where('description', 'Penerimaan dana kas awal BUMDes')
                ->where('transaction_date', '<=', $asOfDate)
                ->first();
            $startingCash = $initialTx ? (float) $initialTx->amount : 0;

            $cashIncome = Transaction::where('fiscal_year_id', $fiscalYear->id)
                ->where('transaction_date', '<=', $asOfDate)
                ->where('type', 'income')
                ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
                ->sum('amount');

            $cashExpense = Transaction::where('fiscal_year_id', $fiscalYear->id)
                ->where('transaction_date', '<=', $asOfDate)
                ->where('type', 'expense')
                ->sum('amount');
        }
        $cashBalance = $startingCash + $cashIncome - $cashExpense;

        // 2. Persediaan & Piutang: Dari Starting balance sheet (BalanceEntry)
        $inventory = $entry ? (float) $entry->inventory_value : 0;
        $otherAssets = $entry ? (float) $entry->other_non_cash_assets_value : 0;

        // 3. Aset Tetap Fisik: Nilai perolehan total aset aktif per tanggal asOfDate
        $fixedAssets = Asset::where('acquisition_date', '<=', $asOfDate)
            ->where('status', 'active')
            ->sum('acquisition_value');

        $totalAktiva = $cashBalance + $inventory + $otherAssets + $fixedAssets;

        // B. PASIVA
        // 1. Kewajiban / Utang: Dari BalanceEntry + Transaksi Utang Dinamis
        $dynamicLiabilityAdditions = Transaction::whereYear('transaction_date', $year)
            ->where('transaction_date', '<=', $asOfDate)
            ->where('type', 'income')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'liability_addition');
            })
            ->sum('amount');

        $dynamicLiabilityReductions = Transaction::whereYear('transaction_date', $year)
            ->where('transaction_date', '<=', $asOfDate)
            ->where('type', 'expense')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'liability_reduction');
            })
            ->sum('amount');

        $liabilities = ($entry ? (float) $entry->liabilities_value : 0) + $dynamicLiabilityAdditions - $dynamicLiabilityReductions;

        // 2. Modal: Dari BalanceEntry + Tambahan Modal Dinamis
        $initialCapital = $entry ? (float) $entry->initial_capital_value : 0;

        $dynamicCapitalAdditions = Transaction::whereYear('transaction_date', $year)
            ->where('transaction_date', '<=', $asOfDate)
            ->where('type', 'income')
            ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
            ->whereHas('transactionCategory', function($q) {
                $q->where('classification', 'capital_addition');
            })
            ->sum('amount');

        $additionalCapital = ($entry ? (float) $entry->additional_capital_value : 0) + $dynamicCapitalAdditions;
        $retainedEarnings = $entry ? (float) $entry->retained_earnings_value : 0;

        // 3. Laba Rugi Berjalan (Kumulatif aktifitas tahun buku ini sampai tanggal)
        $currentYearIncome = Transaction::whereYear('transaction_date', $year)
            ->where('transaction_date', '<=', $asOfDate)
            ->where('type', 'income')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['capital_addition', 'liability_addition']);
            })
            ->sum('amount');

        $currentYearExpense = Transaction::whereYear('transaction_date', $year)
            ->where('transaction_date', '<=', $asOfDate)
            ->where('type', 'expense')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['asset_acquisition', 'liability_reduction']);
            })
            ->sum('amount');

        $currentProfit = $currentYearIncome - $currentYearExpense;

        $totalPasiva = $liabilities + $initialCapital + $additionalCapital + $retainedEarnings + $currentProfit;
        $discrepancy = abs($totalAktiva - $totalPasiva);

        $profile = BumdesProfile::first();
        $logoBase64 = $profile ? $this->imageToBase64($profile->logo_path) : null;
        $sigBase64 = $profile ? $this->imageToBase64($profile->signature_path) : null;

        $data = compact(
            'asOfDate', 'fiscalYear', 'cashBalance', 'inventory', 'otherAssets',
            'fixedAssets', 'totalAktiva', 'liabilities', 'initialCapital',
            'additionalCapital', 'retainedEarnings', 'currentProfit',
            'totalPasiva', 'discrepancy', 'profile', 'logoBase64', 'sigBase64'
        );

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf.balance-sheet', $data)->setPaper('a4', 'portrait');
            return $pdf->download('Neraca_Sederhana_' . $asOfDate . '.pdf');
        }

        if ($request->input('format') === 'excel') {
            $data['isExcel'] = true;
            return Excel::download(new GeneralViewExport('reports.pdf.balance-sheet', $data), 'Neraca_Sederhana_' . $asOfDate . '.xlsx');
        }

        return view('reports.balance-sheet', $data);
    }

    /**
     * Daftar Aset Fisik
     */
    public function assetsList(Request $request)
    {
        $assetGroup = $request->input('asset_group');
        $condition = $request->input('condition');
        $status = $request->input('status');

        $query = Asset::with('businessUnit')->orderBy('acquisition_date', 'desc');

        if ($assetGroup) {
            $query->where('asset_group', $assetGroup);
        }
        if ($condition) {
            $query->where('condition', $condition);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $assets = $query->get();
        $totalValue = $assets->sum('acquisition_value');

        $profile = BumdesProfile::first();
        $logoBase64 = $profile ? $this->imageToBase64($profile->logo_path) : null;
        $sigBase64 = $profile ? $this->imageToBase64($profile->signature_path) : null;

        $data = compact(
            'assets', 'totalValue', 'assetGroup', 'condition', 'status',
            'profile', 'logoBase64', 'sigBase64'
        );

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf.assets', $data)->setPaper('a4', 'landscape');
            return $pdf->download('Laporan_Aset_Fisik.pdf');
        }

        if ($request->input('format') === 'excel') {
            $data['isExcel'] = true;
            return Excel::download(new GeneralViewExport('reports.pdf.assets', $data), 'Laporan_Aset_Fisik.xlsx');
        }

        return view('reports.assets', $data);
    }

    /**
     * Daftar Riwayat Koreksi
     */
    public function correctionsList(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());

        $corrections = CorrectionRelation::with([
            'sourceTransaction.transactionCategory', 'sourceTransaction.businessUnit',
            'reversingTransaction',
            'replacementTransaction'
        ])
        ->whereBetween('created_at', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay()
        ])
        ->orderBy('created_at', 'desc')
        ->get();

        $profile = BumdesProfile::first();
        $logoBase64 = $profile ? $this->imageToBase64($profile->logo_path) : null;
        $sigBase64 = $profile ? $this->imageToBase64($profile->signature_path) : null;

        $data = compact(
            'corrections', 'startDate', 'endDate', 'profile', 'logoBase64', 'sigBase64'
        );

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf.corrections', $data)->setPaper('a4', 'landscape');
            return $pdf->download('Laporan_Riwayat_Koreksi.pdf');
        }

        if ($request->input('format') === 'excel') {
            $data['isExcel'] = true;
            return Excel::download(new GeneralViewExport('reports.pdf.corrections', $data), 'Laporan_Riwayat_Koreksi.xlsx');
        }

        return view('reports.corrections', $data);
    }
}

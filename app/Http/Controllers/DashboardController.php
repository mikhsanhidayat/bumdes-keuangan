<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\BusinessUnit;
use App\Models\FiscalYear;
use App\Models\BalanceEntry;
use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Get active fiscal year
        $activeYear = FiscalYear::where('status', 'active')
            ->orWhere('status', 'reopened')
            ->first();
        
        $yearVal = $activeYear ? $activeYear->year : Carbon::now()->year;

        // 2. Main Cash Summary (Active Year Cash Balance)
        $startingCash = 0;
        $totalIncome = 0;
        $totalExpense = 0;
        if ($activeYear) {
            $initialTx = Transaction::where('fiscal_year_id', $activeYear->id)
                ->where('description', 'Penerimaan dana kas awal BUMDes')
                ->first();
            $startingCash = $initialTx ? (float) $initialTx->amount : 0;

            $totalIncome = Transaction::where('fiscal_year_id', $activeYear->id)
                ->where('type', 'income')
                ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
                ->sum('amount');
            $totalExpense = Transaction::where('fiscal_year_id', $activeYear->id)
                ->where('type', 'expense')
                ->sum('amount');
        }
        $cashBalance = $startingCash + $totalIncome - $totalExpense;

        // 3. This Month Cash Summary
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $incomeThisMonth = Transaction::where('type', 'income')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $expenseThisMonth = Transaction::where('type', 'expense')
            ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        // 4. Estimated Profit/Loss for Active Year
        // Profit = Income (non-capital addition) - Expense (non-asset acquisition)
        $yearIncome = Transaction::whereYear('transaction_date', $yearVal)
            ->where('type', 'income')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['capital_addition', 'liability_addition']);
            })
            ->sum('amount');

        $yearExpense = Transaction::whereYear('transaction_date', $yearVal)
            ->where('type', 'expense')
            ->whereHas('transactionCategory', function($q) {
                $q->whereNotIn('classification', ['asset_acquisition', 'liability_reduction']);
            })
            ->sum('amount');

        $estimatedProfit = $yearIncome - $yearExpense;

        // 5. Chart Data: Monthly Income vs Expense for Active Year
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $monthExpr = $isSqlite ? 'strftime("%m", transaction_date)' : 'MONTH(transaction_date)';

        $monthlyIncomeQuery = Transaction::whereYear('transaction_date', $yearVal)
            ->where('type', 'income')
            ->selectRaw("{$monthExpr} as month, sum(amount) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        $monthlyExpenseQuery = Transaction::whereYear('transaction_date', $yearVal)
            ->where('type', 'expense')
            ->selectRaw("{$monthExpr} as month, sum(amount) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        $chartCategories = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
        $chartIncome = [];
        $chartExpense = [];

        for ($m = 1; $m <= 12; $m++) {
            $mStr = str_pad($m, 2, '0', STR_PAD_LEFT);
            // Pluck index can be '01' or 1 depending on database driver returning types
            $chartIncome[] = (float) ($monthlyIncomeQuery[$mStr] ?? ($monthlyIncomeQuery[$m] ?? 0));
            $chartExpense[] = (float) ($monthlyExpenseQuery[$mStr] ?? ($monthlyExpenseQuery[$m] ?? 0));
        }

        // 6. Cash Balances Per Business Unit
        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();
        $unitBalances = [];
        foreach ($businessUnits as $bu) {
            $buStartingCash = 0;
            $buIncome = 0;
            $buExpense = 0;
            if ($activeYear) {
                $buStartingCash = Transaction::where('fiscal_year_id', $activeYear->id)
                    ->where('business_unit_id', $bu->id)
                    ->where('description', 'Penerimaan dana kas awal BUMDes')
                    ->sum('amount');

                $buIncome = Transaction::where('fiscal_year_id', $activeYear->id)
                    ->where('business_unit_id', $bu->id)
                    ->where('type', 'income')
                    ->where('description', '!=', 'Penerimaan dana kas awal BUMDes')
                    ->sum('amount');

                $buExpense = Transaction::where('fiscal_year_id', $activeYear->id)
                    ->where('business_unit_id', $bu->id)
                    ->where('type', 'expense')
                    ->sum('amount');
            }
            $unitBalances[] = [
                'name' => $bu->name,
                'code' => $bu->code,
                'balance' => $buStartingCash + $buIncome - $buExpense,
            ];
        }

        // 7. Latest 5 Transactions
        $latestTransactions = Transaction::with(['businessUnit', 'transactionCategory'])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        // 8. Starting Balance Discrepancy Check
        $hasDiscrepancy = false;
        $discrepancyAmount = 0;
        if ($activeYear) {
            $entry = BalanceEntry::where('fiscal_year_id', $activeYear->id)->first();
            if ($entry) {
                // Ambil Kas Awal dari transaksi kas awal BUMDes
                $initialTx = Transaction::where('fiscal_year_id', $activeYear->id)
                    ->where('description', 'Penerimaan dana kas awal BUMDes')
                    ->first();
                $startingCash = $initialTx ? (float) $initialTx->amount : 0;

                // Hitung Nilai Aset Tetap Fisik Awal (Saldo Awal / Aset Bawaan)
                $startingFixedAssets = Asset::whereNull('capital_transaction_id')
                    ->whereNull('expense_transaction_id')
                    ->where('status', 'active')
                    ->sum('acquisition_value');

                // Aktiva = Persediaan + Piutang + Kas Awal + Aset Tetap Fisik Awal
                $startingAktiva = (float)$entry->inventory_value + (float)$entry->other_non_cash_assets_value + $startingCash + $startingFixedAssets;
                // Pasiva = Kewajiban + Modal Awal + Modal Tambahan + Laba Ditahan
                $startingPasiva = (float)$entry->liabilities_value + (float)$entry->initial_capital_value + (float)$entry->additional_capital_value + (float)$entry->retained_earnings_value;
                
                $diff = abs($startingAktiva - $startingPasiva);
                if ($diff > 0.01) {
                    $hasDiscrepancy = true;
                    $discrepancyAmount = $diff;
                }
            }
        }

        return view('dashboard.index', compact(
            'activeYear',
            'yearVal',
            'cashBalance',
            'incomeThisMonth',
            'expenseThisMonth',
            'estimatedProfit',
            'chartCategories',
            'chartIncome',
            'chartExpense',
            'unitBalances',
            'latestTransactions',
            'hasDiscrepancy',
            'discrepancyAmount'
        ));
    }
}

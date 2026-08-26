<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\BusinessUnit;
use App\Models\TransactionCategory;
use App\Models\BumdesProfile;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    protected TransactionService $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    /**
     * Tampilkan daftar transaksi terfilter.
     */
    public function index(Request $request)
    {
        $query = Transaction::with(['businessUnit', 'transactionCategory', 'creator'])
            ->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc');

        // Apply filters
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('business_unit_id')) {
            $query->where('business_unit_id', $request->business_unit_id);
        }

        if ($request->filled('category_id')) {
            $query->where('transaction_category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('transaction_date', [$request->start_date, $request->end_date]);
        }

        $transactions = $query->paginate(15)->withQueryString();
        
        $businessUnits = BusinessUnit::where('status', 'active')->get();
        $categories = TransactionCategory::where('status', 'active')->get();

        return view('transactions.index', compact('transactions', 'businessUnits', 'categories'));
    }

    /**
     * Halaman form tambah pemasukan.
     */
    public function createIncome()
    {
        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();
        $categories = TransactionCategory::where('status', 'active')
            ->where('type', 'income')
            ->orderBy('name', 'asc')
            ->get();

        return view('transactions.create-income', compact('businessUnits', 'categories'));
    }

    /**
     * Simpan transaksi pemasukan.
     */
    public function storeIncome(Request $request)
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'business_unit_id' => 'required|exists:business_units,id',
            'transaction_category_id' => 'required|exists:transaction_categories,id',
            'amount' => 'required|numeric|min:1',
            'proof_number' => 'nullable|string|max:100',
            'recipient_payer_name' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'note' => 'nullable|string',
            'proof_file.*' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120', // Maks 5 MB
        ], [
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'business_unit_id.required' => 'Unit usaha wajib dipilih.',
            'transaction_category_id.required' => 'Kategori wajib dipilih.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.numeric' => 'Nominal harus berupa angka.',
            'amount.min' => 'Nominal harus lebih besar dari Rp0.',
            'recipient_payer_name.required' => 'Pihak pembayar wajib diisi.',
            'description.required' => 'Uraian transaksi wajib diisi.',
            'proof_file.*.mimes' => 'Bukti transaksi harus berupa gambar (JPG, JPEG, PNG) atau PDF.',
            'proof_file.*.max' => 'Ukuran berkas tidak boleh melebihi 5 MB.',
        ]);

        $validated['type'] = 'income';
        $attachments = $request->file('proof_file') ?: [];

        $transaction = $this->transactionService->store($validated, $attachments);

        return redirect()->route('transactions.index')
            ->with('toast_success', 'Transaksi Pemasukan ' . $transaction->transaction_number . ' berhasil dicatat.');
    }

    /**
     * Halaman form tambah pengeluaran.
     */
    public function createExpense()
    {
        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();
        $categories = TransactionCategory::where('status', 'active')
            ->where('type', 'expense')
            ->orderBy('name', 'asc')
            ->get();

        return view('transactions.create-expense', compact('businessUnits', 'categories'));
    }

    /**
     * Simpan transaksi pengeluaran.
     */
    public function storeExpense(Request $request)
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'business_unit_id' => 'required|exists:business_units,id',
            'transaction_category_id' => 'required|exists:transaction_categories,id',
            'amount' => 'required|numeric|min:1',
            'proof_number' => 'nullable|string|max:100',
            'recipient_payer_name' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'note' => 'nullable|string',
            'proof_file.*' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ], [
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'business_unit_id.required' => 'Unit usaha wajib dipilih.',
            'transaction_category_id.required' => 'Kategori wajib dipilih.',
            'amount.required' => 'Nominal transaksi wajib diisi.',
            'amount.numeric' => 'Nominal harus berupa angka.',
            'amount.min' => 'Nominal harus lebih besar dari Rp0.',
            'recipient_payer_name.required' => 'Pihak penerima wajib diisi.',
            'description.required' => 'Uraian transaksi wajib diisi.',
            'proof_file.*.mimes' => 'Bukti transaksi harus berupa gambar (JPG, JPEG, PNG) atau PDF.',
            'proof_file.*.max' => 'Ukuran berkas tidak boleh melebihi 5 MB.',
        ]);

        $validated['type'] = 'expense';
        $attachments = $request->file('proof_file') ?: [];

        $transaction = $this->transactionService->store($validated, $attachments);

        return redirect()->route('transactions.index')
            ->with('toast_success', 'Transaksi Pengeluaran ' . $transaction->transaction_number . ' berhasil dicatat.');
    }

    /**
     * Detail transaksi.
     */
    public function show(Transaction $transaction)
    {
        $transaction->load(['businessUnit', 'transactionCategory', 'creator', 'attachments', 'sourceCorrection', 'reversingCorrection', 'replacementCorrection']);
        
        // Find other related corrections if this transaction is part of one
        $correction = null;
        if ($transaction->status === 'corrected') {
            $correction = \App\Models\CorrectionRelation::where('source_transaction_id', $transaction->id)->first();
        } elseif ($transaction->status === 'reversing') {
            $correction = \App\Models\CorrectionRelation::where('reversing_transaction_id', $transaction->id)->first();
        } elseif ($transaction->status === 'replacement') {
            $correction = \App\Models\CorrectionRelation::where('replacement_transaction_id', $transaction->id)->first();
        }

        return view('transactions.show', compact('transaction', 'correction'));
    }

    /**
     * Stream private attachment file safely.
     */
    public function streamAttachment(Transaction $transaction, TransactionAttachment $attachment)
    {
        // Safety double-check to ensure the attachment belongs to the transaction
        if ((int) $attachment->transaction_id !== (int) $transaction->id) {
            abort(404, 'Lampiran tidak ditemukan.');
        }

        $fullPath = Storage::disk('local')->path($attachment->file_path);

        if (!Storage::disk('local')->exists($attachment->file_path)) {
            abort(404, 'File lampiran tidak ditemukan di storage server.');
        }

        // Return file directly from private path
        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . $attachment->original_name . '"'
        ]);
    }

    /**
     * Tampilkan riwayat transaksi koreksi.
     */
    public function corrections()
    {
        $corrections = \App\Models\CorrectionRelation::with(['sourceTransaction', 'reversingTransaction', 'replacementTransaction'])
            ->orderBy('id', 'desc')
            ->paginate(15);

        return view('transactions.corrections', compact('corrections'));
    }

    /**
     * Tampilkan formulir koreksi transaksi.
     */
    public function showCorrect(Transaction $transaction)
    {
        // Pastikan berstatus tercatat atau replacement
        if (!in_array($transaction->status, ['recorded', 'replacement'])) {
            return redirect()->route('transactions.show', $transaction->id)
                ->with('toast_error', 'Transaksi ini tidak dapat dikoreksi.');
        }

        // Cek jika tahun buku ditutup
        if ($transaction->fiscalYear->status === 'closed') {
            return redirect()->route('transactions.show', $transaction->id)
                ->with('toast_error', 'Transaksi pada tahun buku yang telah ditutup tidak dapat dikoreksi.');
        }

        $businessUnits = BusinessUnit::where('status', 'active')->orderBy('name', 'asc')->get();
        
        // Ambil kategori sesuai tipe transaksi
        $categories = TransactionCategory::where('status', 'active')
            ->where('type', $transaction->type)
            ->orderBy('name', 'asc')
            ->get();

        return view('transactions.correct', compact('transaction', 'businessUnits', 'categories'));
    }

    /**
     * Simpan transaksi koreksi (Pembalik & Pengganti).
     */
    public function storeCorrect(Request $request, Transaction $transaction)
    {
        // 1. Validasi Alasan & Kredensial Baru
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:500',
            'transaction_date' => 'required|date',
            'business_unit_id' => 'required|exists:business_units,id',
            'transaction_category_id' => 'required|exists:transaction_categories,id',
            'amount' => 'required|numeric|min:1',
            'proof_number' => 'nullable|string|max:100',
            'recipient_payer_name' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'note' => 'nullable|string',
            'proof_file.*' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:5120',
        ], [
            'reason.required' => 'Alasan koreksi wajib diisi.',
            'reason.min' => 'Alasan koreksi minimal 5 karakter.',
            'transaction_date.required' => 'Tanggal transaksi pengganti wajib diisi.',
            'business_unit_id.required' => 'Unit usaha wajib dipilih.',
            'transaction_category_id.required' => 'Kategori wajib dipilih.',
            'amount.required' => 'Nominal transaksi pengganti wajib diisi.',
            'amount.min' => 'Nominal harus lebih besar dari Rp0.',
            'recipient_payer_name.required' => 'Pihak terkait wajib diisi.',
            'description.required' => 'Uraian wajib diisi.',
            'proof_file.*.mimes' => 'Bukti transaksi harus berupa gambar (JPG, JPEG, PNG) atau PDF.',
            'proof_file.*.max' => 'Ukuran berkas tidak boleh melebihi 5 MB.',
        ]);

        // Tipe transaksi pengganti disamakan dengan kategori terpilih
        $category = TransactionCategory::findOrFail($validated['transaction_category_id']);
        $replacementData = [
            'transaction_date' => $validated['transaction_date'],
            'business_unit_id' => $validated['business_unit_id'],
            'transaction_category_id' => $validated['transaction_category_id'],
            'type' => $category->type,
            'amount' => $validated['amount'],
            'proof_number' => $validated['proof_number'] ?? null,
            'recipient_payer_name' => $validated['recipient_payer_name'],
            'description' => $validated['description'],
            'note' => $validated['note'] ?? null,
        ];

        $attachments = $request->file('proof_file') ?: [];

        // 2. Eksekusi Koreksi via Service
        $result = $this->transactionService->correct($transaction->id, $validated['reason'], $replacementData, $attachments);

        return redirect()->route('transactions.show', $result['replacement']->id)
            ->with('toast_success', 'Koreksi berhasil. Transaksi pembalik ' . $result['reversing']->transaction_number . ' dan pengganti ' . $result['replacement']->transaction_number . ' telah dibuat.');
    }

    /**
     * Cetak daftar transaksi terfilter.
     */
    public function printIndex(Request $request)
    {
        $query = Transaction::with(['businessUnit', 'transactionCategory', 'creator'])
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc');

        // Apply filters
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('business_unit_id')) {
            $query->where('business_unit_id', $request->business_unit_id);
        }

        if ($request->filled('category_id')) {
            $query->where('transaction_category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('transaction_date', [$request->start_date, $request->end_date]);
        }

        $transactions = $query->get();
        
        $profile = BumdesProfile::first() ?: new BumdesProfile([
            'name' => 'BUMDes Karya Mandiri Sejahtera',
            'report_location' => 'Desa'
        ]);

        // Calculate summaries
        $totalIncome = $transactions->where('status', 'recorded')->where('type', 'income')->sum('amount');
        $totalExpense = $transactions->where('status', 'recorded')->where('type', 'expense')->sum('amount');

        return view('transactions.print-index', compact('transactions', 'profile', 'totalIncome', 'totalExpense', 'request'));
    }

    /**
     * Tampilkan halaman cetak kuitansi.
     */
    public function print(Transaction $transaction)
    {
        $transaction->load(['businessUnit', 'transactionCategory', 'creator']);
        $profile = BumdesProfile::first() ?: new BumdesProfile([
            'name' => 'BUMDes Karya Mandiri Sejahtera',
            'report_location' => 'Desa'
        ]);

        $terbilangString = ucwords(trim($this->terbilang(floor((float) $transaction->amount)))) . ' Rupiah';

        return view('transactions.print', compact('transaction', 'profile', 'terbilangString'));
    }

    /**
     * Konversi angka nominal ke huruf terbilang (Bahasa Indonesia).
     */
    private function terbilang(float $number): string
    {
        $number = abs($number);
        if ($number == 0) {
            return "";
        }
        $words = ["", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas"];
        $result = "";

        if ($number < 12) {
            $result = " " . $words[$number];
        } elseif ($number < 20) {
            $result = $this->terbilang($number - 10) . " belas";
        } elseif ($number < 100) {
            $result = $this->terbilang(floor($number / 10)) . " puluh" . $this->terbilang($number % 10);
        } elseif ($number < 200) {
            $result = " seratus" . $this->terbilang($number - 100);
        } elseif ($number < 1000) {
            $result = $this->terbilang(floor($number / 100)) . " ratus" . $this->terbilang($number % 100);
        } elseif ($number < 2000) {
            $result = " seribu" . $this->terbilang($number - 1000);
        } elseif ($number < 1000000) {
            $result = $this->terbilang(floor($number / 1000)) . " ribu" . $this->terbilang($number % 1000);
        } elseif ($number < 1000000000) {
            $result = $this->terbilang(floor($number / 1000000)) . " juta" . $this->terbilang($number % 1000000);
        } elseif ($number < 1000000000000) {
            $result = $this->terbilang(floor($number / 1000000000)) . " milyar" . $this->terbilang(fmod($number, 1000000000));
        } elseif ($number < 1000000000000000) {
            $result = $this->terbilang(floor($number / 1000000000000)) . " trilyun" . $this->terbilang(fmod($number, 1000000000000));
        }

        return $result;
    }
}

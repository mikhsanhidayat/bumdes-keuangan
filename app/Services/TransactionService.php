<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\FiscalYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class TransactionService
{
    /**
     * Hitung saldo kas berjalan (semua unit atau per unit tertentu).
     */
    public function getCashBalance($businessUnitId = null, $asOfDate = null)
    {
        $incomeQuery = Transaction::where('type', 'income');
        $expenseQuery = Transaction::where('type', 'expense');

        if ($businessUnitId) {
            $incomeQuery->where('business_unit_id', $businessUnitId);
            $expenseQuery->where('business_unit_id', $businessUnitId);
        }

        if ($asOfDate) {
            $incomeQuery->where('transaction_date', '<=', $asOfDate);
            $expenseQuery->where('transaction_date', '<=', $asOfDate);
        }

        $totalIncome = $incomeQuery->sum('amount');
        $totalExpense = $expenseQuery->sum('amount');

        return $totalIncome - $totalExpense;
    }

    /**
     * Simpan transaksi baru.
     */
    public function store(array $data, array $attachments = [])
    {
        return DB::transaction(function () use ($data, $attachments) {
            // 1. Cek Tahun Buku Aktif
            $fiscalYear = FiscalYear::where('status', 'active')
                ->orWhere('status', 'reopened')
                ->first();

            if (!$fiscalYear) {
                throw ValidationException::withMessages([
                    'transaction_date' => 'Tidak ada periode tahun buku yang aktif saat ini.',
                ]);
            }

            // Validasi tanggal transaksi harus sesuai dengan tahun buku
            $txDate = \Carbon\Carbon::parse($data['transaction_date']);
            if ($txDate->year !== (int) $fiscalYear->year) {
                throw ValidationException::withMessages([
                    'transaction_date' => "Tanggal transaksi harus berada di tahun buku aktif ({$fiscalYear->year}).",
                ]);
            }

            $amount = (float) $data['amount'];

            // 2. Cek Saldo Kas jika Pengeluaran
            if ($data['type'] === 'expense') {
                $currentBalance = $this->getCashBalance();
                if ($currentBalance - $amount < 0) {
                    throw ValidationException::withMessages([
                        'amount' => sprintf(
                            'Transaksi ditolak! Saldo kas bersama saat ini (Rp%s) tidak mencukupi untuk melakukan pengeluaran sebesar Rp%s.',
                            number_format($currentBalance, 0, ',', '.'),
                            number_format($amount, 0, ',', '.')
                        ),
                    ]);
                }
            }

            // 3. Generate Nomor Transaksi Unik secara Berurutan (TRX-DDMMYYYY-XXXX)
            $dateStr = \Carbon\Carbon::parse($data['transaction_date'])->format('dmY');
            $prefix = "TRX-{$dateStr}-";
            $lastTx = Transaction::where('transaction_number', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastTx) {
                $lastSerial = (int) substr($lastTx->transaction_number, -4);
                $nextNumber = $lastSerial + 1;
            }
            $transactionNumber = $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            // 4. Simpan Transaksi
            $transaction = Transaction::create([
                'transaction_number' => $transactionNumber,
                'transaction_date' => $data['transaction_date'],
                'fiscal_year_id' => $fiscalYear->id,
                'business_unit_id' => $data['business_unit_id'],
                'transaction_category_id' => $data['transaction_category_id'],
                'type' => $data['type'],
                'amount' => $amount,
                'proof_number' => $data['proof_number'] ?? null,
                'recipient_payer_name' => $data['recipient_payer_name'] ?? null,
                'description' => $data['description'],
                'note' => $data['note'] ?? null,
                'creator_id' => Auth::id(),
                'status' => 'recorded',
            ]);

            // 5. Simpan Lampiran (Private Storage)
            foreach ($attachments as $file) {
                // Generate random name
                $randomName = Str::random(40) . '.' . $file->getClientOriginalExtension();
                $originalName = $file->getClientOriginalName();
                $mimeType = $file->getClientMimeType();
                $fileSize = $file->getSize();

                // Simpan di private folder (storage/app/private/attachments)
                $filePath = $file->storeAs('attachments', $randomName);

                TransactionAttachment::create([
                    'transaction_id' => $transaction->id,
                    'original_name' => $originalName,
                    'stored_name' => $randomName,
                    'file_path' => $filePath,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize,
                ]);
            }

            // 6. Catat Audit Log
            activity()
                ->causedBy(Auth::user())
                ->performedOn($transaction)
                ->useLog('transactions')
                ->log(sprintf(
                    'Mencatat transaksi %s (%s) sebesar Rp%s',
                    $transaction->transaction_number,
                    $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                    number_format($transaction->amount, 0, ',', '.')
                ));

            return $transaction;
        });
    }

    /**
     * Proses koreksi transaksi (Audit-Safe).
     */
    public function correct($transactionId, $reason, array $replacementData, array $attachments = [])
    {
        return DB::transaction(function () use ($transactionId, $reason, $replacementData, $attachments) {
            // 1. Ambil Transaksi Sumber & Lock untuk mencegah race condition
            $sourceTx = Transaction::where('id', $transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            // Validasi status
            if (!in_array($sourceTx->status, ['recorded', 'replacement'])) {
                throw ValidationException::withMessages([
                    'reason' => 'Hanya transaksi dengan status Tercatat (recorded) atau Pengganti (replacement) yang dapat dikoreksi.',
                ]);
            }

            // 2. Cek apakah Periode Tahun Buku aktif/reopened
            $fiscalYear = FiscalYear::findOrFail($sourceTx->fiscal_year_id);
            if ($fiscalYear->status === 'closed') {
                throw ValidationException::withMessages([
                    'reason' => 'Tahun buku untuk transaksi ini telah ditutup. Tidak dapat melakukan koreksi.',
                ]);
            }

            // 3. Tentukan rincian Transaksi Pembalik
            // Pemasukan dibalik dengan Pengeluaran, Pengeluaran dibalik dengan Pemasukan
            $reversingType = $sourceTx->type === 'income' ? 'expense' : 'income';
            $reversingAmount = $sourceTx->amount;

            // Hitung dampak saldo kas setelah koreksi
            $currentBalance = $this->getCashBalance();
            $reversingEffect = $reversingType === 'income' ? $reversingAmount : -$reversingAmount;
            $replacementEffect = $replacementData['type'] === 'income' ? (float)$replacementData['amount'] : -(float)$replacementData['amount'];
            
            $finalBalance = $currentBalance + $reversingEffect + $replacementEffect;

            if ($finalBalance < 0) {
                throw ValidationException::withMessages([
                    'amount' => sprintf(
                        'Koreksi ditolak! Koreksi ini akan menyebabkan saldo kas bersama bernilai negatif (Rp%s). Saldo kas saat ini: Rp%s.',
                        number_format($finalBalance, 0, ',', '.'),
                        number_format($currentBalance, 0, ',', '.')
                    ),
                ]);
            }

            // Generate nomor transaksi pembalik (TRX-DDMMYYYY-XXXX)
            $reversingDateStr = \Carbon\Carbon::parse($sourceTx->transaction_date)->format('dmY');
            $reversingPrefix = "TRX-{$reversingDateStr}-";
            $lastTxReversing = Transaction::where('transaction_number', 'like', $reversingPrefix . '%')
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastTxReversing) {
                $lastSerial = (int) substr($lastTxReversing->transaction_number, -4);
                $nextNumber = $lastSerial + 1;
            }
            $reversingNumber = $reversingPrefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            // Buat Transaksi Pembalik
            $reversingTx = Transaction::create([
                'transaction_number' => $reversingNumber,
                'transaction_date' => $sourceTx->transaction_date,
                'fiscal_year_id' => $sourceTx->fiscal_year_id,
                'business_unit_id' => $sourceTx->business_unit_id,
                'transaction_category_id' => $sourceTx->transaction_category_id,
                'type' => $reversingType,
                'amount' => $reversingAmount,
                'proof_number' => $sourceTx->proof_number,
                'recipient_payer_name' => $sourceTx->recipient_payer_name,
                'description' => "Pembalik untuk " . $sourceTx->transaction_number . " - Alasan: " . $reason,
                'note' => "Transaksi pembalik otomatis.",
                'creator_id' => Auth::id(),
                'status' => 'reversing',
            ]);

            // Generate nomor transaksi pengganti (TRX-DDMMYYYY-XXXX)
            $replacementDateStr = \Carbon\Carbon::parse($replacementData['transaction_date'])->format('dmY');
            $replacementPrefix = "TRX-{$replacementDateStr}-";
            $lastTxReplacement = Transaction::where('transaction_number', 'like', $replacementPrefix . '%')
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $nextNumber = 1;
            if ($lastTxReplacement) {
                $lastSerial = (int) substr($lastTxReplacement->transaction_number, -4);
                $nextNumber = $lastSerial + 1;
            }
            $replacementNumber = $replacementPrefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            // Buat Transaksi Pengganti
            $replacementTx = Transaction::create([
                'transaction_number' => $replacementNumber,
                'transaction_date' => $replacementData['transaction_date'],
                'fiscal_year_id' => $fiscalYear->id,
                'business_unit_id' => $replacementData['business_unit_id'],
                'transaction_category_id' => $replacementData['transaction_category_id'],
                'type' => $replacementData['type'],
                'amount' => (float) $replacementData['amount'],
                'proof_number' => $replacementData['proof_number'] ?? null,
                'recipient_payer_name' => $replacementData['recipient_payer_name'],
                'description' => $replacementData['description'],
                'note' => $replacementData['note'] ?? null,
                'creator_id' => Auth::id(),
                'status' => 'replacement',
            ]);

            // Simpan Lampiran untuk Transaksi Pengganti
            foreach ($attachments as $file) {
                $randomName = Str::random(40) . '.' . $file->getClientOriginalExtension();
                $originalName = $file->getClientOriginalName();
                $mimeType = $file->getClientMimeType();
                $fileSize = $file->getSize();

                $filePath = $file->storeAs('attachments', $randomName);

                TransactionAttachment::create([
                    'transaction_id' => $replacementTx->id,
                    'original_name' => $originalName,
                    'stored_name' => $randomName,
                    'file_path' => $filePath,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize,
                ]);
            }

            // 4. Ubah status transaksi sumber menjadi 'corrected'
            $sourceTx->update(['status' => 'corrected']);

            // 5. Simpan hubungan di correction_relations
            \App\Models\CorrectionRelation::create([
                'source_transaction_id' => $sourceTx->id,
                'reversing_transaction_id' => $reversingTx->id,
                'replacement_transaction_id' => $replacementTx->id,
                'reason' => $reason,
            ]);

            // 6. Catat Audit Log
            activity()
                ->causedBy(Auth::user())
                ->performedOn($sourceTx)
                ->useLog('transactions')
                ->withProperties([
                    'reason' => $reason,
                    'reversing_id' => $reversingTx->id,
                    'replacement_id' => $replacementTx->id
                ])
                ->log(sprintf(
                    'Melakukan koreksi transaksi %s. Dibuat pembalik %s dan pengganti %s.',
                    $sourceTx->transaction_number,
                    $reversingTx->transaction_number,
                    $replacementTx->transaction_number
                ));

            return [
                'source' => $sourceTx,
                'reversing' => $reversingTx,
                'replacement' => $replacementTx
            ];
        });
    }
}

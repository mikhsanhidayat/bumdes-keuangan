<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\BusinessUnit;
use App\Models\TransactionCategory;
use App\Models\FiscalYear;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $bendahara;
    protected BusinessUnit $unit;
    protected TransactionCategory $incomeCat;
    protected TransactionCategory $expenseCat;
    protected FiscalYear $fiscalYear;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = User::role('super-admin')->first();
        $this->bendahara = User::role('bendahara')->first();
        
        $this->unit = BusinessUnit::where('code', 'U-AGRI')->first();
        $this->incomeCat = TransactionCategory::where('code', 'INC-AGRI')->first();
        $this->expenseCat = TransactionCategory::where('code', 'EXP-SALARY')->first();
        
        $this->fiscalYear = FiscalYear::where('year', 2026)->first();
    }

    /**
     * Test guest cannot view transactions.
     */
    public function test_guest_cannot_view_transactions(): void
    {
        $response = $this->get('/transactions');
        $response->assertRedirect('/login');
    }

    /**
     * Test Bendahara can record income transaction.
     */
    public function test_bendahara_can_record_income_transaction(): void
    {
        $this->actingAs($this->bendahara);

        Storage::fake('local'); // Because we use default disk (local) for private files

        $file = UploadedFile::fake()->image('nota.png');

        $response = $this->post('/transactions/income', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 15000000, // 15 Juta
            'proof_number' => 'KWT-01',
            'recipient_payer_name' => 'Koperasi Tani',
            'description' => 'Penjualan hasil padi BUMDes',
            'proof_file' => [$file],
        ]);

        $response->assertRedirect('/transactions');
        $this->assertDatabaseHas('transactions', [
            'transaction_number' => 'TRX-03082026-0001',
            'amount' => 15000000,
            'type' => 'income',
            'status' => 'recorded',
        ]);

        // Assert attachment was saved in database and storage
        $tx = Transaction::where('transaction_number', 'TRX-03082026-0001')->first();
        $this->assertCount(1, $tx->attachments);
        
        $attachment = $tx->attachments->first();
        Storage::disk('local')->assertExists($attachment->file_path);
    }

    /**
     * Test expense exceeding balance is rejected.
     */
    public function test_expense_exceeding_balance_is_rejected(): void
    {
        $this->actingAs($this->bendahara);

        // Kas awal adalah 0 karena belum ada transaksi.
        // Coba kurangi kas sebesar 50.000 -> ditolak karena saldo tidak mencukupi
        $response = $this->post('/transactions/expense', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->expenseCat->id,
            'amount' => 50000,
            'recipient_payer_name' => 'Pak Harun',
            'description' => 'Bayar listrik kantor BUMDes',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseMissing('transactions', [
            'type' => 'expense',
        ]);
    }

    /**
     * Test expense with enough balance is accepted.
     */
    public function test_expense_with_enough_balance_is_accepted(): void
    {
        $this->actingAs($this->bendahara);

        // 1. Catat pemasukan dahulu sebesar 100.000
        $this->post('/transactions/income', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 100000,
            'recipient_payer_name' => 'Donatur',
            'description' => 'Sumbangan',
        ]);

        // 2. Catat pengeluaran sebesar 40.000 (cukup) -> sukses
        $response = $this->post('/transactions/expense', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->expenseCat->id,
            'amount' => 40000,
            'recipient_payer_name' => 'Pak Harun',
            'description' => 'Bayar listrik',
        ]);

        $response->assertRedirect('/transactions');
        $this->assertDatabaseHas('transactions', [
            'transaction_number' => 'TRX-03082026-0002',
            'amount' => 40000,
            'type' => 'expense',
            'status' => 'recorded',
        ]);
    }

    /**
     * Test private attachment streaming protection.
     */
    public function test_private_attachment_requires_auth(): void
    {
        $this->actingAs($this->bendahara);

        Storage::fake('local');
        $file = UploadedFile::fake()->image('nota.png');

        $this->post('/transactions/income', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 100000,
            'recipient_payer_name' => 'Donatur',
            'description' => 'Sumbangan',
            'proof_file' => [$file],
        ]);

        $tx = Transaction::where('transaction_number', 'TRX-03082026-0001')->first();
        $attachment = $tx->attachments->first();

        // Logout
        auth()->logout();

        // 1. Guest request -> redirected
        $response = $this->get("/transactions/{$tx->id}/attachment/{$attachment->id}");
        $response->assertRedirect('/login');

        // 2. Login again and access -> success
        $this->actingAs($this->bendahara);
        $response = $this->get("/transactions/{$tx->id}/attachment/{$attachment->id}");
        $response->assertStatus(200);
    }

    /**
     * Test Bendahara can correct a recorded transaction successfully.
     */
    public function test_bendahara_can_correct_recorded_transaction(): void
    {
        $this->actingAs($this->bendahara);

        // 1. Create original transaction
        $this->post('/transactions/income', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 1000000, // Rp 1.000.000
            'recipient_payer_name' => 'Koperasi Unit Desa',
            'description' => 'Sumbangan Awal',
        ]);

        $original = Transaction::where('transaction_number', 'TRX-03082026-0001')->first();
        $this->assertEquals('recorded', $original->status);

        // 2. Perform correction
        $response = $this->post("/transactions/{$original->id}/correct", [
            'reason' => 'Salah ketik nominal harusnya Rp800.000',
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 800000, // Rp 800.000
            'recipient_payer_name' => 'Koperasi Unit Desa',
            'description' => 'Sumbangan Awal yang Benar',
        ]);

        // Should redirect to details page of replacement transaction
        $replacement = Transaction::where('status', 'replacement')->first();
        $response->assertRedirect("/transactions/{$replacement->id}");

        // Assert database values
        $original = $original->fresh();
        $this->assertEquals('corrected', $original->status);

        // Assert reversing transaction exists
        $reversing = Transaction::where('status', 'reversing')->first();
        $this->assertNotNull($reversing);
        $this->assertEquals('expense', $reversing->type); // opposite of original (income)
        $this->assertEquals(1000000, $reversing->amount);

        // Assert replacement transaction exists
        $this->assertNotNull($replacement);
        $this->assertEquals('income', $replacement->type);
        $this->assertEquals(800000, $replacement->amount);

        // Assert correction relation exists
        $this->assertDatabaseHas('correction_relations', [
            'source_transaction_id' => $original->id,
            'reversing_transaction_id' => $reversing->id,
            'replacement_transaction_id' => $replacement->id,
            'reason' => 'Salah ketik nominal harusnya Rp800.000',
        ]);

        // Net balance check:
        // Total Income: original (1.000.000) + replacement (800.000) = 1.800.000
        // Total Expense: reversing (1.000.000) = 1.000.000
        // Net balance: 800.000
        $service = app(\App\Services\TransactionService::class);
        $this->assertEquals(800000, $service->getCashBalance());
    }

    /**
     * Test cannot correct a transaction that has already been corrected.
     */
    public function test_cannot_correct_corrected_transaction(): void
    {
        $this->actingAs($this->bendahara);

        // Create transaction
        $this->post('/transactions/income', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 100000,
            'recipient_payer_name' => 'Donatur',
            'description' => 'Sumbangan',
        ]);

        $original = Transaction::where('transaction_number', 'TRX-03082026-0001')->first();

        // Perform first correction
        $this->post("/transactions/{$original->id}/correct", [
            'reason' => 'Koreksi Pertama',
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 80000,
            'recipient_payer_name' => 'Donatur',
            'description' => 'Sumbangan Pertama',
        ]);

        // Try correcting the original again -> fails redirect back
        $response = $this->get("/transactions/{$original->id}/correct");
        $response->assertRedirect("/transactions/{$original->id}");
        $response->assertSessionHas('toast_error');
    }

    /**
     * Test correcting on closed fiscal year fails.
     */
    public function test_correcting_on_closed_fiscal_year_fails(): void
    {
        $this->actingAs($this->bendahara);

        $this->post('/transactions/income', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 100000,
            'recipient_payer_name' => 'Donatur',
            'description' => 'Sumbangan',
        ]);

        $original = Transaction::where('transaction_number', 'TRX-03082026-0001')->first();

        // Close fiscal year
        $this->fiscalYear->update(['status' => 'closed']);

        // Try correcting -> fails
        $response = $this->post("/transactions/{$original->id}/correct", [
            'reason' => 'Koreksi Tahun Tutup',
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 80000,
            'recipient_payer_name' => 'Donatur',
            'description' => 'Sumbangan Baru',
        ]);

        $response->assertSessionHasErrors('reason');
        $this->assertEquals('recorded', $original->fresh()->status);
    }

    /**
     * Test correction causing negative balance is rejected.
     */
    public function test_correction_causing_negative_balance_is_rejected(): void
    {
        $this->actingAs($this->bendahara);

        // 1. Create original income of 100.000
        $this->post('/transactions/income', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 100000,
            'recipient_payer_name' => 'Donatur',
            'description' => 'Sumbangan',
        ]);

        // 2. Create expense of 80.000 (Remaining cash: 20.000)
        $this->post('/transactions/expense', [
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->expenseCat->id,
            'amount' => 80000,
            'recipient_payer_name' => 'Harun',
            'description' => 'Sewa',
        ]);

        $originalIncome = Transaction::where('transaction_number', 'TRX-03082026-0001')->first();

        // 3. Try to correct original income down to Rp 50.000.
        // Reversing will take out 100.000, replacement adds back 50.000.
        // Net cash would be: 20.000 - 100.000 + 50.000 = -30.000 (negative!)
        // This must be rejected because cash cannot be negative.
        $response = $this->post("/transactions/{$originalIncome->id}/correct", [
            'reason' => 'Ubah nominal pemasukan awal jadi Rp50.000',
            'transaction_date' => '2026-08-03',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'amount' => 50000,
            'recipient_payer_name' => 'Donatur',
            'description' => 'Ubah nominal',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertEquals('recorded', $originalIncome->fresh()->status);
    }

    /**
     * Test authorized user can access print receipt page.
     */
    public function test_authorized_user_can_access_print_receipt_page(): void
    {
        $this->actingAs($this->bendahara);

        // 1. Create a transaction
        $transaction = Transaction::create([
            'transaction_number' => 'TRX-03082026-9999',
            'transaction_date' => '2026-08-03',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'type' => 'income',
            'amount' => 150000,
            'recipient_payer_name' => 'Koperasi Tani',
            'description' => 'Penjualan hasil tani',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded',
        ]);

        // 2. Try to access the print page
        $response = $this->get("/transactions/{$transaction->id}/print");
        $response->assertStatus(200);
        $response->assertViewIs('transactions.print');
        $response->assertSee('Bukti Penerimaan Kas');
        $response->assertSee('TRX-03082026-9999');
        $response->assertSee('Seratus Lima Puluh Ribu Rupiah');
    }

    /**
     * Test guest cannot access print receipt page.
     */
    public function test_guest_cannot_access_print_receipt_page(): void
    {
        // 1. Create a transaction
        $transaction = Transaction::create([
            'transaction_number' => 'TRX-03082026-9998',
            'transaction_date' => '2026-08-03',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'type' => 'income',
            'amount' => 150000,
            'recipient_payer_name' => 'Koperasi Tani',
            'description' => 'Penjualan hasil tani',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded',
        ]);

        // 2. Try to access print page as guest -> redirected to login
        $response = $this->get("/transactions/{$transaction->id}/print");
        $response->assertRedirect('/login');
    }

    /**
     * Test Bendahara can access print transactions list page.
     */
    public function test_bendahara_can_access_print_transactions_list_page(): void
    {
        $this->actingAs($this->bendahara);

        // Create some transactions
        Transaction::create([
            'transaction_number' => 'TRX-03082026-9997',
            'transaction_date' => '2026-08-03',
            'fiscal_year_id' => $this->fiscalYear->id,
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->incomeCat->id,
            'type' => 'income',
            'amount' => 150000,
            'recipient_payer_name' => 'Koperasi Tani',
            'description' => 'Penjualan hasil tani',
            'creator_id' => $this->bendahara->id,
            'status' => 'recorded',
        ]);

        $response = $this->get('/transactions/print-index?type=income&business_unit_id=' . $this->unit->id);
        $response->assertStatus(200);
        $response->assertViewIs('transactions.print-index');
        $response->assertSee('Laporan Daftar Transaksi Kas BUMDes');
        $response->assertSee('TRX-03082026-9997');
    }

    /**
     * Test guest cannot access print transactions list page.
     */
    public function test_guest_cannot_access_print_transactions_list_page(): void
    {
        $response = $this->get('/transactions/print-index');
        $response->assertRedirect('/login');
    }
}


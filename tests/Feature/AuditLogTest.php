<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\BusinessUnit;
use App\Models\FiscalYear;
use App\Models\TransactionCategory;
use App\Models\Transaction;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $direktur;
    protected User $bendahara;
    protected User $pengawas;
    protected FiscalYear $fiscalYear;
    protected BusinessUnit $unit;
    protected TransactionCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = User::role('super-admin')->first();
        $this->direktur = User::role('direktur')->first();
        $this->bendahara = User::role('bendahara')->first();
        $this->pengawas = User::role('pengawas')->first();

        $this->fiscalYear = FiscalYear::where('year', 2026)->first();
        $this->unit = BusinessUnit::first();
        $this->category = TransactionCategory::where('code', 'INC-AGRI')->first();
    }

    /**
     * Test access rights for Audit Log.
     */
    public function test_guest_cannot_view_audit_logs(): void
    {
        $response = $this->get('/audit-logs');
        $response->assertRedirect('/login');
    }

    public function test_non_authorized_roles_cannot_view_audit_logs(): void
    {
        // 1. Bendahara -> 403 Forbidden
        $this->actingAs($this->bendahara);
        $response = $this->get('/audit-logs');
        $response->assertStatus(403);

        // 2. Pengawas -> 403 Forbidden
        $this->actingAs($this->pengawas);
        $response = $this->get('/audit-logs');
        $response->assertStatus(403);
    }

    public function test_authorized_roles_can_view_audit_logs(): void
    {
        // 1. Super Admin -> 200 OK
        $this->actingAs($this->admin);
        $response = $this->get('/audit-logs');
        $response->assertStatus(200);

        // 2. Direktur -> 200 OK
        $this->actingAs($this->direktur);
        $response = $this->get('/audit-logs');
        $response->assertStatus(200);
    }

    /**
     * Test that user actions are correctly logged in activity_log database table.
     */
    public function test_transaction_creation_logs_activity(): void
    {
        $this->actingAs($this->bendahara);

        // Create transaction using post request
        $response = $this->post('/transactions/income', [
            'transaction_date' => '2026-08-01',
            'business_unit_id' => $this->unit->id,
            'transaction_category_id' => $this->category->id,
            'amount' => 150000,
            'recipient_payer_name' => 'Warga Sawal',
            'description' => 'Penjualan kubis segar',
        ]);

        $response->assertRedirect();
        
        // Assert that an activity record was written to the DB
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'transactions',
            'causer_id' => $this->bendahara->id,
            'description' => 'Mencatat transaksi TRX-01082026-0001 (Pemasukan) sebesar Rp150.000',
        ]);
    }

    public function test_audit_logs_can_be_filtered(): void
    {
        $this->actingAs($this->admin);

        // Create a couple of custom activities manually to test filtering
        activity()
            ->causedBy($this->direktur)
            ->useLog('custom_module')
            ->log('Test action by direktur');

        activity()
            ->causedBy($this->admin)
            ->useLog('other_module')
            ->log('Test action by admin');

        // 1. Filter by causer_id
        $response = $this->get('/audit-logs?causer_id=' . $this->direktur->id);
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains(function ($log) {
            return $log->description === 'Test action by direktur';
        }));
        $this->assertFalse($logs->contains(function ($log) {
            return $log->description === 'Test action by admin';
        }));

        // 2. Filter by log_name
        $response = $this->get('/audit-logs?log_name=other_module');
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertFalse($logs->contains(function ($log) {
            return $log->description === 'Test action by direktur';
        }));
        $this->assertTrue($logs->contains(function ($log) {
            return $log->description === 'Test action by admin';
        }));

        // 3. Search text
        $response = $this->get('/audit-logs?search=direktur');
        $response->assertStatus(200);
        $logs = $response->viewData('logs');
        $this->assertTrue($logs->contains(function ($log) {
            return $log->description === 'Test action by direktur';
        }));
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\BumdesProfile;
use App\Models\FiscalYear;
use App\Models\BusinessUnit;
use App\Models\TransactionCategory;
use App\Models\Transaction;
use App\Models\Asset;
use App\Models\CorrectionRelation;
use App\Models\BalanceEntry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Seed Permissions
        $permissions = [
            'manage users',
            'manage profile',
            'manage fiscal years',
            'manage business units',
            'manage categories',
            'manage assets',
            'manage balances',
            'create transactions',
            'correct transactions',
            'view transactions',
            'view reports',
            'export reports',
            'view audit logs',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // 2. Seed Roles and Assign Permissions
        $superAdminRole = Role::create(['name' => 'super-admin']);
        $superAdminRole->givePermissionTo(Permission::all());

        $direkturRole = Role::create(['name' => 'direktur']);
        $direkturRole->givePermissionTo([
            'view transactions',
            'view reports',
            'export reports',
            'view audit logs',
        ]);

        $bendaharaRole = Role::create(['name' => 'bendahara']);
        $bendaharaRole->givePermissionTo([
            'create transactions',
            'correct transactions',
            'view transactions',
            'manage assets',
            'manage balances',
            'view reports',
            'export reports',
        ]);

        $pengawasRole = Role::create(['name' => 'pengawas']);
        $pengawasRole->givePermissionTo([
            'view transactions',
            'view reports',
            'export reports',
        ]);

        // 3. Seed Users
        $usersData = [
            [
                'name' => 'Super Admin BUMDes',
                'username' => 'superadmin',
                'email' => 'admin@bumdes.com',
                'password' => Hash::make('password123'),
                'status' => 'active',
                'role' => 'super-admin',
            ],
            [
                'name' => 'Direktur Utama',
                'username' => 'direktur',
                'email' => 'direktur@bumdes.com',
                'password' => Hash::make('password123'),
                'status' => 'active',
                'role' => 'direktur',
            ],
            [
                'name' => 'Bendahara Keuangan',
                'username' => 'bendahara',
                'email' => 'bendahara@bumdes.com',
                'password' => Hash::make('password123'),
                'status' => 'active',
                'role' => 'bendahara',
            ],
            [
                'name' => 'Perangkat Desa / Pengawas',
                'username' => 'pengawas',
                'email' => 'pengawas@bumdes.com',
                'password' => Hash::make('password123'),
                'status' => 'active',
                'role' => 'pengawas',
            ],
        ];

        foreach ($usersData as $userData) {
            $user = User::create([
                'name' => $userData['name'],
                'username' => $userData['username'],
                'email' => $userData['email'],
                'password' => $userData['password'],
                'status' => $userData['status'],
            ]);
            $user->assignRole($userData['role']);
        }

        // 4. Seed BUMDes Profile
        BumdesProfile::create([
            'name' => 'BUMDes Karya Mandiri Sejahtera',
            'legal_number' => 'AHU-0012345.AH.01.33.2026',
            'address' => 'Jl. Raya Desa No. 10, Desa Makmur, Kec. Subur, Kab. Gemah Ripah, Provinsi Jawa Tengah',
            'phone' => '081234567890',
            'email' => 'karyamandiri@bumdes.com',
            'report_location' => 'Desa Makmur',
            'director_name' => 'Ir. Heru Prasetyo',
            'treasurer_name' => 'Siti Aminah, A.Md.',
            'director_nip' => '198005122010011002',
            'treasurer_nip' => '198509202015032001',
        ]);

        // 5. Seed Fiscal Year
        FiscalYear::create([
            'year' => 2026,
            'status' => 'active',
        ]);

        // 6. Seed Business Units
        $businessUnits = [
            [
                'name' => 'Unit Pertanian & Saprotan',
                'code' => 'U-AGRI',
                'description' => 'Penyediaan pupuk, bibit, obat pertanian, dan jual beli hasil tani desa.',
                'status' => 'active',
            ],
            [
                'name' => 'Unit Peternakan Desa',
                'code' => 'U-LIVESTOCK',
                'description' => 'Penggemukan sapi dan kambing serta pemasaran susu perah.',
                'status' => 'active',
            ],
            [
                'name' => 'Unit Jasa Penyewaan Alat',
                'code' => 'U-RENTAL',
                'description' => 'Penyewaan traktor, mesin penggiling padi, dan tenda pesta desa.',
                'status' => 'active',
            ],
            [
                'name' => 'Unit Perdagangan & Toko Ritel',
                'code' => 'U-TRADE',
                'description' => 'Toko kelontong desa (BUMDes Mart) yang menyediakan kebutuhan pokok.',
                'status' => 'active',
            ],
        ];

        foreach ($businessUnits as $bu) {
            BusinessUnit::create($bu);
        }

        // 7. Seed Transaction Categories
        $categories = [
            // Pemasukan
            [
                'name' => 'Penyertaan Modal Desa',
                'code' => 'INC-CAPITAL',
                'type' => 'income',
                'classification' => 'capital_addition',
                'description' => 'Penerimaan dana penyertaan modal awal/tambahan dari APBDes.',
                'status' => 'active',
            ],
            [
                'name' => 'Pendapatan Jual Hasil Bumi',
                'code' => 'INC-AGRI',
                'type' => 'income',
                'classification' => 'other',
                'description' => 'Pendapatan dari penjualan komoditas pertanian/peternakan.',
                'status' => 'active',
            ],
            [
                'name' => 'Pendapatan Jasa Penyewaan',
                'code' => 'INC-RENTAL',
                'type' => 'income',
                'classification' => 'other',
                'description' => 'Pendapatan hasil penyewaan alat pertanian atau fasilitas desa.',
                'status' => 'active',
            ],
            [
                'name' => 'Pendapatan Bunga Bank',
                'code' => 'INC-INTEREST',
                'type' => 'income',
                'classification' => 'other',
                'description' => 'Pendapatan dari bagi hasil atau bunga tabungan BUMDes.',
                'status' => 'active',
            ],
            // Pengeluaran
            [
                'name' => 'Beban Gaji Pengurus',
                'code' => 'EXP-SALARY',
                'type' => 'expense',
                'classification' => 'operational_expense',
                'description' => 'Gaji bulanan dan insentif pengurus BUMDes.',
                'status' => 'active',
            ],
            [
                'name' => 'Beban Listrik, Air & Internet',
                'code' => 'EXP-UTILITIES',
                'type' => 'expense',
                'classification' => 'operational_expense',
                'description' => 'Pengeluaran rutin bulanan utilitas kantor BUMDes.',
                'status' => 'active',
            ],
            [
                'name' => 'Beban ATK & Cetak',
                'code' => 'EXP-ATK',
                'type' => 'expense',
                'classification' => 'operational_expense',
                'description' => 'Pembelian kertas, bolpoin, tinta printer, dan cetak dokumen.',
                'status' => 'active',
            ],
            [
                'name' => 'Perolehan Aset - Pembelian Kendaraan Truk',
                'code' => 'EXP-TRUCK',
                'type' => 'expense',
                'classification' => 'asset_acquisition',
                'description' => 'Pengeluaran untuk pembelian truk operasional unit perdagangan.',
                'status' => 'active',
            ],
            [
                'name' => 'Perolehan Aset - Pembelian Mesin Giling',
                'code' => 'EXP-MACHINE',
                'type' => 'expense',
                'classification' => 'asset_acquisition',
                'description' => 'Pengeluaran untuk pembelian mesin penggiling padi unit rental.',
                'status' => 'active',
            ],
            [
                'name' => 'Beban Operasional Lainnya',
                'code' => 'EXP-OTHER',
                'type' => 'expense',
                'classification' => 'operational_expense',
                'description' => 'Pengeluaran kecil tak terduga untuk operasional sehari-hari.',
                'status' => 'active',
            ],
            [
                'name' => 'Penerimaan Utang / Pinjaman',
                'code' => 'INC-LOAN',
                'type' => 'income',
                'classification' => 'liability_addition',
                'description' => 'Penerimaan dana pinjaman dari bank atau pihak ketiga.',
                'status' => 'active',
            ],
            [
                'name' => 'Pembayaran Utang / Cicilan Pokok',
                'code' => 'EXP-LOAN-REPAY',
                'type' => 'expense',
                'classification' => 'liability_reduction',
                'description' => 'Pengeluaran untuk pembayaran pokok pinjaman / utang.',
                'status' => 'active',
            ],
            [
                'name' => 'Pendapatan Toko Ritel & Kelontong',
                'code' => 'INC-TRADE',
                'type' => 'income',
                'classification' => 'other',
                'description' => 'Pendapatan dari unit usaha ritel desa.',
                'status' => 'active',
            ],
        ];

        foreach ($categories as $cat) {
            TransactionCategory::create($cat);
        }

        // 8. Seed Default Balance Entry (Saldo Awal Neraca)
        if (!app()->environment('testing')) {
            BalanceEntry::create([
                'fiscal_year_id' => 1,
                'as_of_date' => '2026-01-01',
                'inventory_value' => 15000000.00,
                'other_non_cash_assets_value' => 10000000.00,
                'liabilities_value' => 20000000.00,
                'initial_capital_value' => 450000000.00, // Rp350M Modal Uang + Rp100M Modal Aset Kantor BUMDes
                'additional_capital_value' => 0.00,
                'retained_earnings_value' => 0.00,
            ]);

            // Helper to get business unit and category IDs easily
            $units = BusinessUnit::all()->keyBy('code');
            $cats = TransactionCategory::all()->keyBy('code');
            $creator = User::where('username', 'bendahara')->first() ?? User::first();
            $creatorId = $creator->id;

            // Helper to easily create transactions with sequential numbering
            $createTx = function (array $data) use ($units, $cats, $creatorId) {
                $dateStr = \Carbon\Carbon::parse($data['transaction_date'])->format('dmY');
                $prefix = "TRX-{$dateStr}-";
                
                $lastTx = Transaction::where('transaction_number', 'like', $prefix . '%')
                    ->orderBy('transaction_number', 'desc')
                    ->first();
                    
                $nextNumber = 1;
                if ($lastTx) {
                    $lastSerial = (int) substr($lastTx->transaction_number, -4);
                    $nextNumber = $lastSerial + 1;
                }
                $txNumber = $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
                
                return Transaction::create(array_merge([
                    'transaction_number' => $txNumber,
                    'fiscal_year_id' => 1,
                    'creator_id' => $creatorId,
                    'status' => 'recorded',
                ], $data));
            };

            // 9. Seed Kas Awal Transaction
            $createTx([
                'transaction_date' => '2026-01-01',
                'business_unit_id' => $units['U-TRADE']->id,
                'transaction_category_id' => $cats['INC-CAPITAL']->id,
                'type' => 'income',
                'amount' => 345000000.00,
                'proof_number' => 'P-0001',
                'recipient_payer_name' => 'Pemerintah Desa',
                'description' => 'Penerimaan dana kas awal BUMDes',
                'note' => 'Pencatatan kas awal tahun dari sisa tahun buku sebelumnya.',
            ]);

            // 10. Seed Penyertaan Modal Desa untuk Unit-Unit Usaha (Tanggal 10 s/d 25 Jan)
            $modalInjections = [
                ['date' => '2026-01-10', 'unit' => 'U-TRADE', 'amount' => 150000000.00, 'desc' => 'Penyertaan Modal Desa untuk Unit Ritel'],
                ['date' => '2026-01-15', 'unit' => 'U-AGRI', 'amount' => 100000000.00, 'desc' => 'Penyertaan Modal Desa untuk Unit Pertanian & Saprotan'],
                ['date' => '2026-01-20', 'unit' => 'U-RENTAL', 'amount' => 150000000.00, 'desc' => 'Penyertaan Modal Desa untuk Unit Jasa Penyewaan Alat'],
                ['date' => '2026-01-25', 'unit' => 'U-LIVESTOCK', 'amount' => 100000000.00, 'desc' => 'Penyertaan Modal Desa untuk Unit Peternakan Desa'],
            ];

            foreach ($modalInjections as $mi) {
                $createTx([
                    'transaction_date' => $mi['date'],
                    'business_unit_id' => $units[$mi['unit']]->id,
                    'transaction_category_id' => $cats['INC-CAPITAL']->id,
                    'type' => 'income',
                    'amount' => $mi['amount'],
                    'proof_number' => 'P-MODAL-' . $mi['unit'],
                    'recipient_payer_name' => 'APBDesa Makmur',
                    'description' => $mi['desc'],
                ]);
            }

            // 11. Seed Rutin Bulanan Pengeluaran (Januari - Agustus 2026)
            // ATK (tanggal 5), Gaji (tanggal 25), Utilitas (tanggal 28)
            $months = [
                '01' => 'Januari',
                '02' => 'Februari',
                '03' => 'Maret',
                '04' => 'April',
                '05' => 'Mei',
                '06' => 'Juni',
                '07' => 'Juli',
                '08' => 'Agustus'
            ];

            foreach ($months as $mCode => $mName) {
                // Tanggal 5: ATK
                $atkDetails = [
                    'U-TRADE' => 250000.00,
                    'U-AGRI' => 150000.00,
                    'U-RENTAL' => 150000.00,
                    'U-LIVESTOCK' => 100000.00,
                ];
                foreach ($atkDetails as $uCode => $amount) {
                    $createTx([
                        'transaction_date' => "2026-{$mCode}-05",
                        'business_unit_id' => $units[$uCode]->id,
                        'transaction_category_id' => $cats['EXP-ATK']->id,
                        'type' => 'expense',
                        'amount' => $amount,
                        'proof_number' => "K-ATK-{$mCode}-{$uCode}",
                        'recipient_payer_name' => 'Toko Alat Tulis Kita',
                        'description' => "Pembelian Alat Tulis Kantor rutin untuk {$units[$uCode]->name}",
                    ]);
                }

                // Tanggal 25: Gaji Pengurus
                $salaryDetails = [
                    'U-TRADE' => 4000000.00,
                    'U-AGRI' => 3000000.00,
                    'U-RENTAL' => 3000000.00,
                    'U-LIVESTOCK' => 3000000.00,
                ];
                foreach ($salaryDetails as $uCode => $amount) {
                    $createTx([
                        'transaction_date' => "2026-{$mCode}-25",
                        'business_unit_id' => $units[$uCode]->id,
                        'transaction_category_id' => $cats['EXP-SALARY']->id,
                        'type' => 'expense',
                        'amount' => $amount,
                        'proof_number' => "K-GAJI-{$mCode}-{$uCode}",
                        'recipient_payer_name' => 'Pengurus Unit ' . $uCode,
                        'description' => "Pembayaran gaji bulanan pengurus {$units[$uCode]->name}",
                    ]);
                }

                // Tanggal 28: Listrik, Air & Internet
                $utilityDetails = [
                    'U-TRADE' => 500000.00,
                    'U-AGRI' => 200000.00,
                    'U-RENTAL' => 300000.00,
                    'U-LIVESTOCK' => 200000.00,
                ];
                foreach ($utilityDetails as $uCode => $amount) {
                    $createTx([
                        'transaction_date' => "2026-{$mCode}-28",
                        'business_unit_id' => $units[$uCode]->id,
                        'transaction_category_id' => $cats['EXP-UTILITIES']->id,
                        'type' => 'expense',
                        'amount' => $amount,
                        'proof_number' => "K-UTL-{$mCode}-{$uCode}",
                        'recipient_payer_name' => 'PLN / PDAM / Provider',
                        'description' => "Pembayaran tagihan listrik, air, dan internet bulanan {$units[$uCode]->name}",
                    ]);
                }
            }

            // 12. Seed Pendapatan Bulanan Usaha
            // Unit Ritel (U-TRADE) - Pendapatan Ritel Bulanan (INC-TRADE) di akhir bulan
            $retailRevenues = [
                '01' => 20000000.00,
                '02' => 22000000.00,
                '03' => 25000000.00,
                '04' => 24000000.00,
                '05' => 26000000.00,
                '06' => 28000000.00,
                '07' => 27000000.00,
                '08' => 15000000.00,
            ];
            foreach ($retailRevenues as $mCode => $amount) {
                $day = ($mCode === '02') ? '28' : '30';
                if ($mCode === '08') $day = '26'; // Agustus pertengahan/akhir
                
                $createTx([
                    'transaction_date' => "2026-{$mCode}-{$day}",
                    'business_unit_id' => $units['U-TRADE']->id,
                    'transaction_category_id' => $cats['INC-TRADE']->id,
                    'type' => 'income',
                    'amount' => $amount,
                    'proof_number' => "M-RTL-{$mCode}",
                    'recipient_payer_name' => 'Konsumen Toko Kelontong',
                    'description' => 'Pendapatan penjualan harian/bulanan BUMDes Mart',
                ]);
            }

            // Unit Pertanian (U-AGRI) - Pendapatan Hasil Bumi (INC-AGRI) setiap tanggal 15
            $agriRevenues = [
                '02' => 15000000.00,
                '03' => 22000000.00,
                '04' => 18000000.00,
                '05' => 25000000.00,
                '06' => 30000000.00,
                '07' => 28000000.00,
                '08' => 12000000.00,
            ];
            foreach ($agriRevenues as $mCode => $amount) {
                $createTx([
                    'transaction_date' => "2026-{$mCode}-15",
                    'business_unit_id' => $units['U-AGRI']->id,
                    'transaction_category_id' => $cats['INC-AGRI']->id,
                    'type' => 'income',
                    'amount' => $amount,
                    'proof_number' => "M-AGRI-{$mCode}",
                    'recipient_payer_name' => 'Pengepul Hasil Tani Desa',
                    'description' => 'Pendapatan penjualan komoditas pertanian hasil bumi',
                ]);
            }

            // Unit Jasa Rental (U-RENTAL) - Pendapatan Jasa (INC-RENTAL) setiap tanggal 20
            $rentalRevenues = [
                '02' => 8000000.00,
                '03' => 10000000.00,
                '04' => 12000000.00,
                '05' => 9000000.00,
                '06' => 15000000.00,
                '07' => 14000000.00,
                '08' => 5000000.00,
            ];
            foreach ($rentalRevenues as $mCode => $amount) {
                $createTx([
                    'transaction_date' => "2026-{$mCode}-20",
                    'business_unit_id' => $units['U-RENTAL']->id,
                    'transaction_category_id' => $cats['INC-RENTAL']->id,
                    'type' => 'income',
                    'amount' => $amount,
                    'proof_number' => "M-RNT-{$mCode}",
                    'recipient_payer_name' => 'Kelompok Tani Desa',
                    'description' => 'Pendapatan sewa alat traktor dan mesin penggiling padi',
                ]);
            }

            // Unit Peternakan (U-LIVESTOCK) - Pendapatan Hasil Ternak (INC-AGRI) insidental
            $createTx([
                'transaction_date' => '2026-04-18',
                'business_unit_id' => $units['U-LIVESTOCK']->id,
                'transaction_category_id' => $cats['INC-AGRI']->id,
                'type' => 'income',
                'amount' => 40000000.00,
                'proof_number' => 'M-ANM-04',
                'recipient_payer_name' => 'Pasar Hewan Raya',
                'description' => 'Pendapatan penjualan 3 ekor sapi penggemukan',
            ]);

            $createTx([
                'transaction_date' => '2026-07-18',
                'business_unit_id' => $units['U-LIVESTOCK']->id,
                'transaction_category_id' => $cats['INC-AGRI']->id,
                'type' => 'income',
                'amount' => 35000000.00,
                'proof_number' => 'M-ANM-07',
                'recipient_payer_name' => 'Konsumen Kurban Desa',
                'description' => 'Pendapatan penjualan 10 ekor kambing ternak desa',
            ]);

            // 13. Seed Transaksi Pinjaman & Cicilan
            // Penerimaan dana pinjaman Bank Jateng (10 Mei 2026)
            $createTx([
                'transaction_date' => '2026-05-10',
                'business_unit_id' => $units['U-TRADE']->id,
                'transaction_category_id' => $cats['INC-LOAN']->id,
                'type' => 'income',
                'amount' => 50000000.00,
                'proof_number' => 'M-LOAN-BANK',
                'recipient_payer_name' => 'Bank Jateng Cabang Kab.',
                'description' => 'Penerimaan dana pinjaman modal kerja unit perdagangan ritel',
            ]);

            // Pembayaran cicilan Bank Jateng (10 Juni, 10 Juli, 10 Agustus)
            $loanRepayDates = ['06', '07', '08'];
            foreach ($loanRepayDates as $mCode) {
                $createTx([
                    'transaction_date' => "2026-{$mCode}-10",
                    'business_unit_id' => $units['U-TRADE']->id,
                    'transaction_category_id' => $cats['EXP-LOAN-REPAY']->id,
                    'type' => 'expense',
                    'amount' => 5000000.00,
                    'proof_number' => "K-LOAN-{$mCode}",
                    'recipient_payer_name' => 'Bank Jateng Cabang Kab.',
                    'description' => "Pembayaran cicilan pokok pinjaman Bank Jateng (Bulan ke-{$mCode})",
                ]);
            }

            // 14. Seed Transaksi Koreksi Audit Trail
            // 12 Maret 2026: Transaksi salah input pengeluaran ATK Unit Rental sebesar Rp2.500.000 (status: corrected)
            $sourceTx = $createTx([
                'transaction_date' => '2026-03-12',
                'business_unit_id' => $units['U-RENTAL']->id,
                'transaction_category_id' => $cats['EXP-OTHER']->id,
                'type' => 'expense',
                'amount' => 2500000.00,
                'proof_number' => 'K-ERR-03',
                'recipient_payer_name' => 'Toko Alat Tulis Kita',
                'description' => 'Pembelian sparepart traktor unit rental',
            ]);
            $sourceTx->update(['status' => 'corrected']);

            // 12 Maret 2026: Transaksi pembalik (reversing) bertipe income Rp2.500.000
            $reversingTx = $createTx([
                'transaction_date' => '2026-03-12',
                'business_unit_id' => $units['U-RENTAL']->id,
                'transaction_category_id' => $cats['EXP-OTHER']->id,
                'type' => 'income',
                'amount' => 2500000.00,
                'proof_number' => 'K-ERR-03',
                'recipient_payer_name' => 'Toko Alat Tulis Kita',
                'description' => 'Pembalik untuk ' . $sourceTx->transaction_number . ' - Alasan: Kesalahan input nominal pembelian sparepart',
                'note' => 'Transaksi pembalik otomatis.',
            ]);
            $reversingTx->update(['status' => 'reversing']);

            // 13 Maret 2026: Transaksi pengganti (replacement) bertipe expense Rp1.500.000
            $replacementTx = $createTx([
                'transaction_date' => '2026-03-13',
                'business_unit_id' => $units['U-RENTAL']->id,
                'transaction_category_id' => $cats['EXP-OTHER']->id,
                'type' => 'expense',
                'amount' => 1500000.00,
                'proof_number' => 'K-REV-03',
                'recipient_payer_name' => 'Toko Alat Tulis Kita',
                'description' => 'Pembelian sparepart traktor unit rental (Revisi)',
            ]);
            $replacementTx->update(['status' => 'replacement']);

            // Catat relasi koreksi
            CorrectionRelation::create([
                'source_transaction_id' => $sourceTx->id,
                'reversing_transaction_id' => $reversingTx->id,
                'replacement_transaction_id' => $replacementTx->id,
                'reason' => 'Kesalahan input nominal pembelian sparepart oleh bendahara',
            ]);

            // 15. Seed Aset Fisik & Transaksi Perolehan Aset
            // Aset 1: Kantor BUMDes Karya Mandiri (Aset Saldo Awal / Aset Bawaan)
            Asset::create([
                'code' => 'AST-01012026-0001',
                'name' => 'Kantor BUMDes Karya Mandiri',
                'asset_group' => 'bangunan',
                'business_unit_id' => $units['U-TRADE']->id,
                'acquisition_date' => '2026-01-01',
                'acquisition_value' => 100000000.00,
                'quantity' => 1,
                'unit' => 'Unit',
                'condition' => 'baik',
                'description' => 'Bangunan kantor pusat BUMDes Karya Mandiri Sejahtera',
                'status' => 'active',
                'capital_transaction_id' => null,
                'expense_transaction_id' => null,
            ]);

            // Aset 2: Truk Engkel Hino (Pembelian Tunai)
            $truckTx = $createTx([
                'transaction_date' => '2026-02-10',
                'business_unit_id' => $units['U-TRADE']->id,
                'transaction_category_id' => $cats['EXP-TRUCK']->id,
                'type' => 'expense',
                'amount' => 120000000.00,
                'proof_number' => 'K-AST-TRUCK',
                'recipient_payer_name' => 'Dealer Hino Sejahtera',
                'description' => 'Pembelian/perolehan aset Truk Engkel Hino (AST-10022026-0001)',
            ]);

            Asset::create([
                'code' => 'AST-10022026-0001',
                'name' => 'Truk Engkel Hino',
                'asset_group' => 'kendaraan',
                'business_unit_id' => $units['U-TRADE']->id,
                'acquisition_date' => '2026-02-10',
                'acquisition_value' => 120000000.00,
                'quantity' => 1,
                'unit' => 'Unit',
                'condition' => 'baik',
                'description' => 'Truk operasional logistik unit usaha ritel desa',
                'status' => 'active',
                'capital_transaction_id' => null,
                'expense_transaction_id' => $truckTx->id,
            ]);

            // Aset 3: Mesin Pencacah Pakan Ternak (Pembelian Tunai)
            $machineTx = $createTx([
                'transaction_date' => '2026-03-05',
                'business_unit_id' => $units['U-LIVESTOCK']->id,
                'transaction_category_id' => $cats['EXP-MACHINE']->id,
                'type' => 'expense',
                'amount' => 15000000.00,
                'proof_number' => 'K-AST-MCH',
                'recipient_payer_name' => 'Toko Teknik Karya',
                'description' => 'Pembelian/perolehan aset Mesin Pencacah Pakan Ternak (AST-05032026-0001)',
            ]);

            Asset::create([
                'code' => 'AST-05032026-0001',
                'name' => 'Mesin Pencacah Pakan Ternak',
                'asset_group' => 'mesin_peralatan',
                'business_unit_id' => $units['U-LIVESTOCK']->id,
                'acquisition_date' => '2026-03-05',
                'acquisition_value' => 15000000.00,
                'quantity' => 1,
                'unit' => 'Unit',
                'condition' => 'baik',
                'description' => 'Mesin pengolah pakan silase untuk ternak kambing dan sapi desa',
                'status' => 'active',
                'capital_transaction_id' => null,
                'expense_transaction_id' => $machineTx->id,
            ]);
        } else {
            BalanceEntry::create([
                'fiscal_year_id' => 1,
                'as_of_date' => '2026-01-01',
                'inventory_value' => 0,
                'other_non_cash_assets_value' => 0,
                'liabilities_value' => 0,
                'initial_capital_value' => 0,
                'additional_capital_value' => 0,
                'retained_earnings_value' => 0,
            ]);
        }
    }
}

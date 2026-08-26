<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\BumdesProfile;
use App\Models\FiscalYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class SettingsController extends Controller
{
    // =========================================================================
    // 1. IDENTITAS BUMDES
    // =========================================================================

    public function bumdes()
    {
        $profile = BumdesProfile::first() ?: new BumdesProfile();
        return view('settings.bumdes', compact('profile'));
    }

    public function updateBumdes(Request $request)
    {
        $profile = BumdesProfile::first();
        if (!$profile) {
            $profile = new BumdesProfile();
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'legal_number' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'delete_logo' => 'nullable|string|in:0,1',
            'report_location' => 'required|string|max:255',
            'director_name' => 'required|string|max:255',
            'treasurer_name' => 'required|string|max:255',
            'director_nip' => 'nullable|string|max:50',
            'treasurer_nip' => 'nullable|string|max:50',
            'signature' => 'nullable|image|mimes:png|max:1024', // PNG only for signatures
            'delete_signature' => 'nullable|string|in:0,1',
        ], [
            'name.required' => 'Nama BUMDes wajib diisi.',
            'report_location.required' => 'Tempat penerbitan laporan wajib diisi.',
            'director_name.required' => 'Nama direktur wajib diisi.',
            'treasurer_name.required' => 'Nama bendahara wajib diisi.',
            'logo.max' => 'Ukuran logo tidak boleh lebih dari 2 MB.',
            'signature.mimes' => 'Gambar tanda tangan harus berupa file PNG (latar transparan).',
            'signature.max' => 'Ukuran tanda tangan tidak boleh lebih dari 1 MB.',
        ]);

        $profile->name = $validated['name'];
        $profile->legal_number = $validated['legal_number'] ?? null;
        $profile->address = $validated['address'] ?? null;
        $profile->phone = $validated['phone'] ?? null;
        $profile->email = $validated['email'] ?? null;
        $profile->report_location = $validated['report_location'];
        $profile->director_name = $validated['director_name'];
        $profile->treasurer_name = $validated['treasurer_name'];
        $profile->director_nip = $validated['director_nip'] ?? null;
        $profile->treasurer_nip = $validated['treasurer_nip'] ?? null;

        // Handle Logo Upload
        if ($request->hasFile('logo')) {
            if ($profile->logo_path) {
                Storage::disk('public')->delete($profile->logo_path);
            }
            $logoPath = $request->file('logo')->store('bumdes', 'public');
            $profile->logo_path = $logoPath;
        } elseif ($request->input('delete_logo') === '1') {
            if ($profile->logo_path) {
                Storage::disk('public')->delete($profile->logo_path);
            }
            $profile->logo_path = null;
        }

        // Handle Signature Upload
        if ($request->hasFile('signature')) {
            if ($profile->signature_path) {
                Storage::disk('public')->delete($profile->signature_path);
            }
            $signaturePath = $request->file('signature')->store('bumdes', 'public');
            $profile->signature_path = $signaturePath;
        } elseif ($request->input('delete_signature') === '1') {
            if ($profile->signature_path) {
                Storage::disk('public')->delete($profile->signature_path);
            }
            $profile->signature_path = null;
        }

        $profile->save();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($profile)
            ->useLog('settings')
            ->log('Memperbarui informasi identitas BUMDes');

        return redirect()->route('settings.bumdes')
            ->with('toast_success', 'Identitas BUMDes berhasil diperbarui.');
    }

    // =========================================================================
    // 2. MANAJEMEN PENGGUNA
    // =========================================================================

    public function users()
    {
        $users = User::with('roles')->paginate(10);
        $roles = Role::all();
        return view('settings.users', compact('users', 'roles'));
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash|unique:users,username',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|string|exists:roles,name',
            'status' => 'required|string|in:active,inactive',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'role.required' => 'Role wajib dipilih.',
            'status.required' => 'Status wajib diisi.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status' => $validated['status'],
        ]);

        $user->assignRole($validated['role']);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->useLog('user_management')
            ->log('Membuat akun pengguna baru: ' . $user->username);

        return redirect()->route('settings.users')
            ->with('toast_success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|alpha_dash|unique:users,username,' . $user->id,
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|string|exists:roles,name',
            'status' => 'required|string|in:active,inactive',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan.',
            'role.required' => 'Role wajib dipilih.',
            'status.required' => 'Status wajib diisi.',
        ]);

        // Prevent self deactivation or demotion of current super admin
        if ($user->id === auth()->id() && ($validated['status'] === 'inactive' || $validated['role'] !== 'super-admin')) {
            return redirect()->route('settings.users')
                ->with('toast_error', 'Anda tidak dapat menonaktifkan atau mengubah peran akun Anda sendiri.');
        }

        $user->update([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'status' => $validated['status'],
        ]);

        $user->syncRoles([$validated['role']]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->useLog('user_management')
            ->log('Memperbarui akun pengguna: ' . $user->username);

        return redirect()->route('settings.users')
            ->with('toast_success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleUserStatus(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('settings.users')
                ->with('toast_error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->useLog('user_management')
            ->log(sprintf('Mengubah status akun %s menjadi %s', $user->username, $newStatus));

        return redirect()->route('settings.users')
            ->with('toast_success', 'Status akun ' . $user->name . ' berhasil diubah menjadi ' . ($newStatus === 'active' ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function resetUserPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->useLog('user_management')
            ->log('Mereset kata sandi akun pengguna: ' . $user->username);

        return redirect()->route('settings.users')
            ->with('toast_success', 'Kata sandi pengguna ' . $user->name . ' berhasil di-reset.');
    }

    // =========================================================================
    // 3. TAHUN BUKU
    // =========================================================================

    public function fiscalYears()
    {
        $fiscalYears = FiscalYear::orderBy('year', 'desc')->get();
        return view('settings.fiscal-years', compact('fiscalYears'));
    }

    public function storeFiscalYear(Request $request)
    {
        $validated = $request->validate([
            'year' => 'required|integer|min:2000|max:2100|unique:fiscal_years,year',
        ], [
            'year.required' => 'Tahun wajib diisi.',
            'year.integer' => 'Tahun harus berupa angka.',
            'year.unique' => 'Tahun buku tersebut sudah terdaftar.',
            'year.min' => 'Tahun minimal 2000.',
            'year.max' => 'Tahun maksimal 2100.',
        ]);

        // Check if there is already an active fiscal year
        $activeYearExists = FiscalYear::where('status', 'active')->exists();

        $fy = FiscalYear::create([
            'year' => $validated['year'],
            'status' => $activeYearExists ? 'closed' : 'active', // Default to closed if another is active
        ]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($fy)
            ->useLog('settings')
            ->log('Mendaftarkan tahun buku baru: ' . $fy->year);

        return redirect()->route('settings.fiscal-years')
            ->with('toast_success', 'Tahun buku ' . $fy->year . ' berhasil ditambahkan.');
    }

    public function closeFiscalYear(Request $request, FiscalYear $fiscalYear)
    {
        if ($fiscalYear->status !== 'active' && $fiscalYear->status !== 'reopened') {
            return redirect()->route('settings.fiscal-years')
                ->with('toast_error', 'Tahun buku ini sudah ditutup.');
        }

        \Illuminate\Support\Facades\DB::transaction(function() use ($fiscalYear) {
            $fiscalYear->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);

            // Rollover otomatis ke tahun buku berikutnya jika ada
            $nextYear = FiscalYear::where('year', $fiscalYear->year + 1)->first();
            if ($nextYear) {
                // Cari atau buat BalanceEntry untuk tahun baru
                $nextEntry = \App\Models\BalanceEntry::firstOrCreate(
                    ['fiscal_year_id' => $nextYear->id],
                    [
                        'as_of_date' => $nextYear->year . '-01-01',
                        'inventory_value' => 0,
                        'other_non_cash_assets_value' => 0,
                        'liabilities_value' => 0,
                        'initial_capital_value' => 0,
                        'additional_capital_value' => 0,
                        'retained_earnings_value' => 0,
                    ]
                );

                // Jalankan sinkronisasi saldo awal dari tahun yang ditutup
                $balanceController = app(\App\Http\Controllers\BalanceController::class);
                $balanceController->syncStartingBalanceFromPrevious($nextEntry, $fiscalYear);
            }
        });

        activity()
            ->causedBy(auth()->user())
            ->performedOn($fiscalYear)
            ->useLog('settings')
            ->log('Menutup tahun buku: ' . $fiscalYear->year);

        return redirect()->route('settings.fiscal-years')
            ->with('toast_success', 'Tahun buku ' . $fiscalYear->year . ' berhasil ditutup.');
    }

    public function reopenFiscalYear(Request $request, FiscalYear $fiscalYear)
    {
        if ($fiscalYear->status !== 'closed') {
            return redirect()->route('settings.fiscal-years')
                ->with('toast_error', 'Tahun buku ini sedang tidak ditutup.');
        }

        $validated = $request->validate([
            'reopened_reason' => 'required|string|min:5',
        ], [
            'reopened_reason.required' => 'Alasan membuka kembali tahun buku wajib diisi.',
            'reopened_reason.min' => 'Alasan minimal harus 5 karakter.',
        ]);

        // Ensure there are no other active or reopened fiscal years
        $activeExists = FiscalYear::whereIn('status', ['active', 'reopened'])->exists();
        if ($activeExists) {
            return redirect()->route('settings.fiscal-years')
                ->with('toast_error', 'Tutup tahun buku yang aktif terlebih dahulu sebelum membuka kembali tahun buku lain.');
        }

        $fiscalYear->update([
            'status' => 'reopened',
            'reopened_reason' => $validated['reopened_reason'],
        ]);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($fiscalYear)
            ->useLog('settings')
            ->withProperty('reason', $validated['reopened_reason'])
            ->log('Membuka kembali tahun buku ' . $fiscalYear->year . ' dengan alasan: ' . $validated['reopened_reason']);

        return redirect()->route('settings.fiscal-years')
            ->with('toast_success', 'Tahun buku ' . $fiscalYear->year . ' berhasil dibuka kembali.');
    }
}


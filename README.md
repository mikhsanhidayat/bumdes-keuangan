<div align="center">

<img src="https://img.shields.io/badge/Laravel-v10-FF2D20?style=for-the-badge&logo=laravel&logoColor=white"/>
<img src="https://img.shields.io/badge/PHP-8.1+-777BB4?style=for-the-badge&logo=php&logoColor=white"/>
<img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white"/>
<img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge"/>
<img src="https://img.shields.io/badge/Tests-48%20Passed-brightgreen?style=for-the-badge&logo=checkmarx"/>

<br/><br/>

# 🏦 BUMDes Keuangan v1.0

### Sistem Manajemen Keuangan Digital untuk Badan Usaha Milik Desa

*Pencatatan transaksi kas, laporan neraca & laba rugi, manajemen aset tetap,*  
*audit trail koreksi, dan akses multi-role — semua dalam satu platform.*

<br/>

[📸 Demo Fitur](#-fitur-utama) • [⚙️ Instalasi](#️-instalasi) • [📋 Dokumentasi](#-laporan-keuangan) • [🤝 Kontribusi](#-kontribusi)

</div>

---

## 📖 Latar Belakang

BUMDes di banyak desa masih mengelola keuangan secara manual menggunakan buku besar kertas. Metode ini rentan terhadap:

- ❌ Kesalahan perhitungan saldo
- ❌ Kerusakan atau kehilangan dokumen fisik
- ❌ Proses pembuatan laporan yang lambat (2–3 hari kerja)
- ❌ Minimnya transparansi bagi pihak pengawas

**BUMDes Keuangan** hadir sebagai solusi digitalisasi pembukuan desa yang lengkap, akurat, dan mudah digunakan oleh staf non-teknis sekalipun.

---

## ✨ Fitur Utama

| Fitur | Deskripsi |
|---|---|
| 📊 **Dashboard Interaktif** | Grafik statistik kas masuk/keluar harian & ringkasan keuangan real-time |
| 💸 **Manajemen Transaksi** | Pencatatan kas masuk & keluar per unit usaha dengan kode unik otomatis |
| 📒 **Buku Kas Harian** | Running balance harian dengan filter tanggal & unit usaha |
| 📅 **Rekap Bulanan & Tahunan** | Perbandingan surplus/defisit per bulan dan lintas tahun buku |
| 📈 **Laporan Laba Rugi** | Kalkulasi otomatis pendapatan vs beban operasional |
| 💧 **Laporan Arus Kas** | Rincian mutasi kas dari aktivitas operasional, investasi & pendanaan |
| ⚖️ **Neraca Sederhana** | Validasi Aktiva = Pasiva otomatis dengan status SEIMBANG/TIDAK SEIMBANG |
| 🏗️ **Daftar Aset Tetap** | Inventaris aset fisik dengan pencatatan perolehan dan nilai investasi |
| 🔁 **Koreksi Transaksi** | Audit-safe correction: reversing + replacement transaction |
| 👥 **Multi-Role Akses** | Super Admin, Direktur, Bendahara, Pengawas — hak akses berbeda |
| 📤 **Ekspor PDF & Excel** | Semua laporan dapat diunduh dalam format PDF dan Excel |
| 📆 **Manajemen Tahun Buku** | Pergantian & tutup buku tahunan yang aman |

---

## 🏗️ Teknologi yang Digunakan

- **Backend:** Laravel 10, PHP 8.1+
- **Database:** MySQL 8.0 dengan Eloquent ORM
- **Autentikasi & Otorisasi:** Laravel Breeze + Spatie Laravel Permission
- **Frontend:** Blade Templating, Vanilla CSS, Chart.js
- **Ekspor:** DomPDF (PDF), Maatwebsite Excel
- **Testing:** PHPUnit — 48 tests, 292 assertions ✅

---

## 📐 Struktur Database

```
users                  → Data pengguna & role
bumdes_profiles        → Profil & identitas BUMDes
fiscal_years           → Manajemen tahun anggaran
business_units         → Unit usaha BUMDes
transaction_categories → Kategori transaksi (klasifikasi akuntansi)
transactions           → Pencatatan kas masuk & keluar
assets                 → Inventaris aset tetap
balance_entries        → Saldo neraca awal per tahun buku
correction_relations   → Relasi koreksi audit trail
```

---

## ⚙️ Instalasi

### Prasyarat
- PHP >= 8.1
- Composer
- MySQL 8.0
- Node.js & NPM

### Langkah Instalasi

```bash
# 1. Clone repository
git clone https://github.com/mikhsanhidayat/bumdes-keuangan.git
cd bumdes-keuangan

# 2. Install dependencies
composer install
npm install

# 3. Salin file environment
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Konfigurasi database di .env
DB_DATABASE=bumdes_keuangan
DB_USERNAME=root
DB_PASSWORD=

# 6. Jalankan migrasi & seeder
php artisan migrate:fresh --seed

# 7. Build assets
npm run build

# 8. Jalankan server
php artisan serve
```

Akses aplikasi di: **http://localhost:8000**

---

## 👤 Akun Default

| Role | Username | Password |
|---|---|---|
| Super Admin | `superadmin` | `password` |
| Direktur | `direktur` | `password` |
| Bendahara | `bendahara` | `password` |
| Pengawas | `pengawas` | `password` |

> ⚠️ Segera ganti password setelah login pertama di lingkungan produksi.

---

## 📋 Laporan Keuangan

Aplikasi ini menghasilkan 6 jenis laporan keuangan:

1. **Buku Kas Harian** — Mutasi kas dengan running balance
2. **Rekapitulasi Bulanan** — Surplus/defisit per bulan
3. **Rekapitulasi Tahunan** — Perbandingan lintas tahun buku
4. **Laporan Laba Rugi** — Pendapatan vs Beban operasional
5. **Laporan Arus Kas** — Arus kas operasional, investasi & pendanaan
6. **Neraca Sederhana** — Posisi keuangan Aktiva vs Pasiva

---

## 🧪 Menjalankan Tests

```bash
php artisan test
```

```
Tests:    48 passed (292 assertions)
Duration: ~8 seconds
```

---

## 🤝 Kontribusi

Pull request sangat terbuka! Untuk perubahan besar, harap buka issue terlebih dahulu untuk mendiskusikan apa yang ingin Anda ubah.

1. Fork repository ini
2. Buat branch fitur: `git checkout -b fitur/nama-fitur`
3. Commit perubahan: `git commit -m 'feat: tambah fitur X'`
4. Push ke branch: `git push origin fitur/nama-fitur`
5. Buat Pull Request

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE).

---

<div align="center">

Dibuat dengan ❤️ oleh **mikhsanhidayat**  
© 2026 BUMDes Karya Mandiri Sejahtera

</div>

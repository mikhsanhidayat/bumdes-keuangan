# Progres Pengerjaan: Sistem Informasi Pengelolaan Keuangan BUMDes

Dokumen ini melacak tahapan pembangunan aplikasi yang sudah dikerjakan dan rencana tahapan berikutnya.

---

## 📊 Ringkasan Status Fase Pengerjaan

| Fase | Deskripsi Fitur / Komponen | Status | Keterangan |
| :--- | :--- | :---: | :--- |
| **Fase 1** | **Inisialisasi Proyek & Fondasi Sistem** | **✅ Selesai** | Laravel 13, MySQL, Tailwind, Alpine, Layout & Auth dasar |
| **Fase 2** | **Master Data & Pengaturan Inti** | **✅ Selesai** | Identitas BUMDes, Tahun Buku, Unit Usaha, Kategori & Akun |
| **Fase 3** | **Transaksi & Pengelolaan Bukti Transaksi** | **✅ Selesai** | Form Pemasukan/Pengeluaran, Upload Bukti Private, Cek Saldo |
| **Fase 4** | **Mekanisme Koreksi Transaksi (Audit-Safe)** | **✅ Selesai** | Transaksi Pembalik & Pengganti, Timeline, Alasan Koreksi |
| **Fase 5** | **Aset & Pengelolaan Saldo Neraca** | **✅ Selesai** | CRUD Aset (AST-xxx), Input Saldo Kewajiban, Modal, Persediaan |
| **Fase 6** | **Dashboard Interaktif & Laporan Keuangan** | **✅ Selesai** | Grafik ApexCharts, Buku Kas Harian, Rekap, Neraca, Laba Rugi, Ekspor PDF/Excel |
| **Fase 7** | **Audit Log, Keamanan & Pengujian Akhir** | **✅ Selesai** | Log aktivitas master data & ekspor, Otomatisasi pengujian akhir, README |
| **Fase 8** | **Otomatisasi Transaksi Utang & Modal** | **✅ Selesai** | Sinkronisasi dinamis transaksi kas utang/modal langsung ke laporan Neraca |
| **Fase 9** | **Otomatisasi Input Kode Master Data** | **✅ Selesai** | Kode otomatis untuk Unit Usaha (U-xxx) & Kategori (INC-xxx / EXP-xxx) |
| **Fase 10** | **Cetak Kuitansi Transaksi** | **✅ Selesai** | Cetak kuitansi digital pemasukan/pengeluaran dengan format ramah cetak (A4) & ejaan Terbilang |
| **Fase 11** | **Otomatisasi & Kunci Pengaman Saldo Awal (Auto-Balance & Safety Lock)** | **✅ Selesai** | Uang Sekarang, Modal Awal, Laba Ditahan otomatis, Kunci Pengaman, serta Rollover Berantai (Cascade) |
| **Fase 12** | **Cetak Daftar Transaksi Terfilter** | **✅ Selesai** | Cetak seluruh daftar transaksi terfilter dengan layout A4 landscape, rekap finansial, & tanda tangan |
| **Fase 13** | **Otomatisasi Transaksi Aset, Perbaikan Dashboard, & Integrasi Hosting** | **✅ Selesai** | Auto-transaction/initial-capital aset, perbaikan saldo awal dashboard, integrasi `.htaccess` bypass symlink & logo kustom |

---

## 🛠️ Detail Pekerjaan yang Telah Diselesaikan

### Fase 1: Inisialisasi Proyek & Fondasi Sistem (SELESAI)
1. **Inisialisasi Framework:** Framework Laravel v13.23.0 berhasil di-install.
2. **Koneksi Database:** Berhasil dikonfigurasi untuk menggunakan MySQL pada database `bumdes`.
3. **Integrasi Frontend:** Tailwind CSS v4, Alpine.js, dan Vite berjalan dengan baik. Font default diubah ke **Plus Jakarta Sans** demi estetika premium.
4. **Custom Authentication:**
   - Halaman masuk di: [login.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/auth/login.blade.php)
   - Controller dengan rate limiter di: [AuthController.php](file:///d:/MY_PROJECT/bumdes/app/Http/Controllers/AuthController.php)
   - Blokir akun nonaktif di: [EnsureUserIsActive.php](file:///d:/MY_PROJECT/bumdes/app/Http/Middleware/EnsureUserIsActive.php)
5. **Layout Dashboard Utama:**
   - Master Layout di: [app.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/layouts/app.blade.php)
   - Sidebar interaktif di: [sidebar-content.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/layouts/partials/sidebar-content.blade.php)
   - Halaman Dashboard Sederhana di: [index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/dashboard/index.blade.php)

### Fase 2: Master Data & Pengaturan Inti (SELESAI)
1. **Identitas BUMDes:** Form profil BUMDes lengkap dengan fitur upload logo & tanda tangan digital PNG (dengan live preview Alpine.js) di halaman: [bumdes.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/settings/bumdes.blade.php)
2. **Manajemen Pengguna:** CRUD akun pengguna (tambah, edit, toggle status aktif/nonaktif, reset kata sandi) oleh Super Admin di halaman: [users.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/settings/users.blade.php)
3. **Periode Tahun Buku:** Penutupan tahun buku aktif, penambahan tahun buku baru, dan log pembukaan kembali dengan validasi alasan wajib di halaman: [fiscal-years.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/settings/fiscal-years.blade.php)
4. **Unit Usaha:** CRUD unit usaha dengan penguncian aksi hapus jika data sudah terpakai di transaksi/aset di halaman: [index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/master/business-units/index.blade.php)
5. **Kategori Transaksi:** CRUD kategori transaksi pemasukan/pengeluaran dengan fitur penguncian identitas utama jika sudah memiliki transaksi di halaman: [index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/master/categories/index.blade.php)

### Fase 3: Transaksi & Pengelolaan Bukti Transaksi (SELESAI)
1. **Service Transaksi:** Pembuatan [TransactionService.php](file:///d:/MY_PROJECT/bumdes/app/Services/TransactionService.php) dengan transaksi database aman, validasi kecukupan saldo kas, dan upload lampiran bukti.
2. **Form Pemasukan & Pengeluaran:** Form input terperinci dengan preview multifile Alpine.js di halaman [create-income.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/create-income.blade.php) dan [create-expense.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/create-expense.blade.php).
3. **Private Storage:** Bukti nota/kuitansi diletakkan di private storage, dialirkan aman secara online melalui method tepercaya di [TransactionController@streamAttachment](file:///d:/MY_PROJECT/bumdes/app/Http/Controllers/TransactionController.php#L174).
4. **Daftar & Detail Transaksi:** Halaman daftar mutasi keuangan terfilter di [index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/index.blade.php) and rincian transaksi dengan preview media file secara visual di [show.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/show.blade.php).

### Fase 4: Mekanisme Koreksi Transaksi (Audit-Safe) (SELESAI)
1. **Logika Transaksi Koreksi:** Metode `correct()` di [TransactionService.php](file:///d:/MY_PROJECT/bumdes/app/Services/TransactionService.php) memproses pembetulan transaksi secara aman dan atomik (lock data asal, generate transaksi pembalik dan pengganti, simpan relasi koreksi di DB).
2. **Validasi Saldo Negatif:** Server memverifikasi bahwa total koreksi tidak menyebabkan saldo kas bersama bernilai negatif.
3. **Formulir Koreksi & Live Preview:** Halaman [correct.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/correct.blade.php) menyediakan form alasan koreksi dan live preview kalkulasi dampak kas (Pembalik + Pengganti = Dampak Bersih) didukung Alpine.js.
4. **Riwayat Koreksi:** Halaman khusus audit log riwayat koreksi transaksi di [corrections.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/corrections.blade.php).

### Fase 5: Aset & Pengelolaan Saldo Neraca (SELESAI)
1. **CRUD Aset Fisik BUMDes:** Formulir manajemen aset tetap BUMDes dengan kode otomatis `AST-YYYY-xxxxx`, validasi harga, kuantitas, satuan, dan penanggung jawab di [master/assets/index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/master/assets/index.blade.php).
2. **Saldo Awal Neraca (Non-Kas):** Halaman form untuk menginput nominal persediaan, piutang, utang kewajiban, modal awal, modal tambahan, dan laba ditahan di [master/balances/index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/master/balances/index.blade.php).
3. **Persamaan Neraca & Peringatan Selisih:** Perhitungan neraca dinamis (Aktiva vs Pasiva) real-time menggunakan Alpine.js. Sistem menampilkan kotak peringatan merah jika Aktiva dan Pasiva tidak seimbang beserta selisih nominalnya.

### Fase 6: Dashboard Interaktif & Laporan Keuangan (SELESAI)
1. **Dashboard Metrik & ApexCharts:** Grafik tren pemasukan vs pengeluaran 12 bulan terakhir dengan legenda tengah dan abbreviasi nominal Y-axis premium di [dashboard/index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/dashboard/index.blade.php).
2. **Laporan Keuangan Web & PDF/Excel:** Menyediakan 7 jenis modul laporan keuangan lengkap dengan filter periode, Kop Surat resmi, tanda tangan bendahara/direktur, dan penyesuaian khusus agar file Excel bersih tanpa Kop untuk audit data yang nyaman.

### Fase 7: Audit Log, Keamanan & Pengujian Akhir (SELESAI)
1. **Halaman Histori Audit Log:** Menyajikan tabel histori pelacakan aktivitas penting di [audit-logs/index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/audit-logs/index.blade.php) lengkap dengan modal perbandingan nilai lama vs baru didukung Alpine.js.
2. **README & Panduan Backup/Restore:** Dokumentasi pengoperasian database (`mysqldump`) dan directory media file.

---

## 🧪 Status Pengujian Otomatis (Lulus 100%)

Semua fungsi krusial pada Fase 1 s/d 7 telah diuji secara otomatis dan lulus pengujian menggunakan PHPUnit:

| Berkas Pengujian | Skenario Uji | Status |
| :--- | :--- | :---: |
| [AuthTest.php](file:///d:/MY_PROJECT/bumdes/tests/Feature/AuthTest.php) | Halaman login guest dapat diakses | **Lulus** |
| | Login dengan kredensial yang benar dialihkan ke `/dashboard` | **Lulus** |
| | Login dengan sandi salah ditolak | **Lulus** |
| | Akun pengguna berstatus `inactive` ditolak login | **Lulus** |
| | Pengguna terautentikasi dapat keluar (logout) | **Lulus** |
| | Pengguna terautentikasi dapat memuat halaman dashboard utama | **Lulus** |
| [MasterDataTest.php](file:///d:/MY_PROJECT/bumdes/tests/Feature/MasterDataTest.php) | Super Admin dapat melakukan CRUD Unit Usaha | **Lulus** |
| | Bendahara ditolak ketika mencoba memodifikasi Unit Usaha | **Lulus** |
| | Unit usaha yang sudah memiliki transaksi ditolak untuk dihapus | **Lulus** |
| | Super Admin dapat melakukan CRUD Kategori Transaksi | **Lulus** |
| | Kategori yang sudah memiliki transaksi ditolak untuk dihapus | **Lulus** |
| | Identitas utama kategori terkunci saat diedit jika sudah memiliki transaksi | **Lulus** |
| | Super Admin dapat mengelola penambahan, penutupan, dan pembukaan kembali tahun buku | **Lulus** |
| [TransactionTest.php](file:///d:/MY_PROJECT/bumdes/tests/Feature/TransactionTest.php) | Guest ditolak ketika mengakses transaksi | **Lulus** |
| | Bendahara dapat mencatat transaksi pemasukan dengan upload bukti | **Lulus** |
| | Transaksi pengeluaran yang melebihi saldo kas tersedia ditolak otomatis | **Lulus** |
| | Transaksi pengeluaran dengan saldo mencukupi berhasil disimpan | **Lulus** |
| | Berkas lampiran di private storage tidak dapat dibuka tanpa login terdaftar | **Lulus** |
| | Bendahara dapat melakukan koreksi transaksi tercatat secara otomatis | **Lulus** |
| | Koreksi ulang terhadap transaksi yang sudah dikoreksi ditolak | **Lulus** |
| | Koreksi pada tahun buku yang ditutup ditolak | **Lulus** |
| | Koreksi nominal yang menyebabkan saldo kas berjalan menjadi negatif ditolak | **Lulus** |
| [AssetAndBalanceTest.php](file:///d:/MY_PROJECT/bumdes/tests/Feature/AssetAndBalanceTest.php) | Super Admin dapat melakukan CRUD Aset Fisik | **Lulus** |
| | Non-Admin ditolak ketika memodifikasi Aset Fisik | **Lulus** |
| | Super Admin dapat mengisi saldo awal neraca (non-kas) | **Lulus** |
| | Non-Admin ditolak ketika memodifikasi saldo awal neraca | **Lulus** |
| [ReportTest.php](file:///d:/MY_PROJECT/bumdes/tests/Feature/ReportTest.php) | Guest ditolak saat mengakses seluruh laporan keuangan | **Lulus** |
| | Pengguna dengan peran terdaftar dapat memuat 7 laporan keuangan | **Lulus** |
| | Buku kas harian secara akurat menghitung Saldo Berjalan (*running balance*) | **Lulus** |
| | Laporan Laba Rugi mengisolasi akun non-operasional (Penyertaan modal & pembelian aset) | **Lulus** |
| | Ekspor laporan PDF dan Excel mengembalikan respon 200 dan format MIME-type tepat | **Lulus** |
| [AuditLogTest.php](file:///d:/MY_PROJECT/bumdes/tests/Feature/AuditLogTest.php) | Guest dan pengguna non-admin/direktur ditolak mengakses audit log | **Lulus** |
| | Admin dan Direktur Utama berhasil memuat halaman audit log | **Lulus** |
| | Pencatatan transaksi baru secara otomatis menulis record pada log aktivitas | **Lulus** |
| | Filter berdasarkan user, kategori modul, dan pencarian teks berjalan lancar | **Lulus** |

### Fase 8: Otomatisasi Transaksi Utang & Modal (SELESAI)
1. **Pilihan Klasifikasi Kategori Baru:** Menambahkan klasifikasi laporan `liability_addition` (Penerimaan Utang) dan `liability_reduction` (Pembayaran Utang) pada form dan skema validasi kategori.
2. **Kalkulasi Neraca Dinamis:** Memperbarui perhitungan **Kewajiban / Utang** dan **Modal Penyertaan Tambahan** pada Neraca Sederhana secara real-time berdasarkan mutasi transaksi kas berjalan.
3. **Isolasi Laba Rugi operasional:** Memastikan transaksi pembiayaan non-operasional di atas tidak mengganggu validitas laporan Laba Rugi operasional berjalan.
4. **Pengujian Terintegrasi:** Membuat unit/feature test komprehensif di `AutomationNeracaTest.php` untuk memverifikasi keseimbangan neraca secara otomatis.

---

## 🐛 Bug / Masalah yang Diketahui

### Bug #1: Nilai Kewajiban/Utang di Panel Neraca Dinamis (/balances) Tidak Diperbarui Secara Real-time

- **Halaman Terpengaruh:** `/balances` (menu Saldo Neraca)
- **Deskripsi Masalah:** Setelah pengguna mencatat transaksi pemasukan dengan kategori `liability_addition` (Penerimaan Utang), nilai baris **Utang / Kewajiban** di panel **Neraca Dinamis (Real-time)** di sebelah kanan halaman `/balances` TIDAK berubah dan masih menampilkan nilai saldo awal saja (dari BalanceEntry). Hal ini berbeda dengan tampilan Laporan Neraca Sederhana di `/reports/balance-sheet` yang sudah menghitungnya secara dinamis dengan benar.
- **Akar Penyebab:** `BalanceController@index` menggunakan kalkulasi kewajiban yang hanya membaca nilai statis dari `BalanceEntry`, sementara `ReportController@balanceSheet` sudah diperbarui pada Fase 8 untuk menghitung secara dinamis dari transaksi. Pembaruan serupa belum diterapkan ke `BalanceController`.
- **Status:** ✅ Selesai Diperbaiki — Logika perhitungan dinamis (kewajiban, modal tambahan, dan laba berjalan) telah diselaraskan penuh antara `BalanceController` dan `ReportController` serta lolos pengujian otomatis.

---

### Fase 9: Otomatisasi Input Kode Master Data (SELESAI)
1. **Otomatisasi Kode Unit Usaha:** Sistem secara otomatis mendeteksi unit usaha yang ada untuk menghasilkan kode berurutan (`U-001`, `U-002`, dst.) jika dikosongkan.
2. **Otomatisasi Kode Kategori Transaksi:** Sistem secara otomatis memisahkan jenis kategori untuk menghasilkan kode berurutan (`INC-001`, `INC-002` untuk pemasukan, dan `EXP-001`, `EXP-002` untuk pengeluaran) jika dikosongkan.
3. **Pembersihan Antarmuka (UI):** Menghilangkan kolom input kode pada form Tambah Unit Usaha dan Tambah Kategori, serta mengubah kolom input kode pada form Edit/Ubah menjadi bersifat *Read-Only* agar meminimalkan kesalahan input pengguna.

### Fase 10: Fitur Cetak Kuitansi Transaksi (SELESAI)
1. **Route Baru & Controller:** Menambahkan route `/transactions/{transaction}/print` dan method `print()` di [TransactionController.php](file:///d:/MY_PROJECT/bumdes/app/Http/Controllers/TransactionController.php) beserta helper `terbilang` (konversi nominal angka ke ejaan huruf Bahasa Indonesia).
2. **Desain Print-Friendly:** Membuat view [print.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/print.blade.php) dengan Kop Surat BUMDes lengkap, tabel detail bukti penerimaan/pengeluaran kas, nominal terbilang, tiga kolom tanda tangan (Pihak Terkait, Bendahara, Direktur), dan optimasi cetak satu halaman A4 menggunakan CSS `@media print`.
3. **Penyematan Tombol:** Menambahkan tombol **Cetak Kuitansi** di halaman detail transaksi [show.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/show.blade.php).
4. **Pengujian Otomatis:** Menambahkan skenario test case di [TransactionTest.php](file:///d:/MY_PROJECT/bumdes/tests/Feature/TransactionTest.php) dan memastikan kelulusan 100%.

### Fase 11: Otomatisasi & Kunci Pengaman Saldo Awal (Auto-Balance & Safety Lock) (SELESAI)
1. **Otomatisasi Input Saldo Neraca (Auto-Balance):** Menghilangkan kolom input manual *Laba Ditahan* lama. Menambahkan kolom input **Uang Sekarang (Kas Awal)** dan membiarkan sistem menghitung Laba/Rugi Ditahan secara otomatis berdasarkan persamaan akuntansi agar neraca selalu seimbang sempurna (100% balanced).
2. **Kunci Pengaman Saldo Awal (Safety Lock):** Sistem secara otomatis mendeteksi jika sudah ada transaksi operasional harian yang dicatat pada tahun buku aktif. Ketika transaksi harian sudah dimulai, tombol edit saldo awal akan disembunyikan dan banner peringatan edit terkunci ditampilkan di UI, serta validasi backend akan menolak segala upaya modifikasi saldo awal demi keamanan audit.
3. **Pembersihan Seeder Dana Awal:** Mengubah default modal awal dan laba ditahan seeder menjadi 0 agar pengguna dapat mengisi saldo awal mereka sendiri dari keadaan bersih.
4. **Otomatisasi Rollover Berantai (Cascade Rollover):** Jika pengguna menginput tanggal setoran modal pertama historis di masa lalu (misal: 2024) pada tahun buku aktif 2026, sistem akan otomatis membuat Tahun Buku perantara (2024, 2025) secara tertutup di database, mencatat transaksi awal di tahun pendirian tersebut, dan mengalirkan saldo akhir secara berantai sebagai saldo awal pembuka tahun berikutnya secara instan.
5. **Integrasi Tutup Buku Otomatis:** Ketika pengguna menutup tahun buku aktif di menu Pengaturan, sistem secara otomatis menghitung sisa saldo akhir tahun tersebut dan menyalinnya sebagai saldo awal pembuka tahun buku baru berikutnya di database.
6. **Ikon Informasi Tooltip Edukasi:** Menambahkan ikon bantuan `(?)` dengan tooltip interaktif (Alpine.js) di sebelah label Laba/Rugi Ditahan untuk memberikan edukasi penjelasan istilah akuntansi dasar secara mandiri kepada pengguna umum.

### Fase 12: Fitur Cetak Daftar Transaksi Terfilter (SELESAI)
1. **Route Baru & Controller:** Menambahkan route `/transactions/print-index` (sebelum wildcard) dan method `printIndex()` di [TransactionController.php](file:///d:/MY_PROJECT/bumdes/app/Http/Controllers/TransactionController.php) untuk memfilter daftar transaksi secara dinamis sesuai parameter request.
2. **Desain Print-Friendly Landscape:** Membuat view [print-index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/print-index.blade.php) dengan layout landscape A4, Kop Surat BUMDes resmi, tabel data transaksi terperinci, rekapitulasi nominal keuangan (Total Pemasukan, Total Pengeluaran, dan Selisih Surplus/Defisit), serta 3 kolom tanda tangan resmi di bagian bawah.
3. **Penyematan Tombol:** Menambahkan tombol **Cetak Daftar** berwarna hijau dengan ikon printer di bagian atas halaman Pencatatan Transaksi [index.blade.php](file:///d:/MY_PROJECT/bumdes/resources/views/transactions/index.blade.php) yang meneruskan query filter pencarian saat ini ke link cetak.
4. **Pengujian Otomatis:** Menambahkan skenario test case di [TransactionTest.php](file:///d:/MY_PROJECT/bumdes/tests/Feature/TransactionTest.php) dan memastikan kelulusan 100%.

### Fase 13: Otomatisasi Transaksi Aset, Perbaikan Dashboard, & Integrasi Hosting (SELESAI)
1. **Otomatisasi Transaksi Aset Fisik:**
   - Menambahkan kolom `capital_transaction_id` dan `expense_transaction_id` pada tabel `assets`.
   - Mengotomatiskan pencatatan transaksi pengeluaran (Beli Tunai) dan mutasi modal + pengeluaran (Hibah) saat pendaftaran aset baru.
   - Mengotomatiskan pembaruan/penghapusan transaksi terkait ketika aset diubah atau didelete.
2. **Otomatisasi Saldo Awal Aset Bawaan:**
   - Pendaftaran aset berjenis "Saldo Awal / Aset Bawaan" secara otomatis mengakumulasikan nilainya ke kolom `initial_capital_value` (Modal Awal) pada tabel `balance_entries`.
   - Perubahan nominal/kuantitas aset bawaan menyesuaikan nilai modal awal secara otomatis di database.
   - Penghapusan aset bawaan mengurangi kembali nilai modal awal di saldo neraca secara otomatis agar seimbang sempurna.
3. **Penyelarasan Saldo Awal Dashboard:**
   - Memperbarui perhitungan `$startingAktiva` di `DashboardController.php` agar menjumlahkan nilai Aset Tetap Fisik Awal (`$startingFixedAssets`), menyelaraskannya dengan pasiva modal awal sehingga panel status keseimbangan saldo neraca di Dashboard sukses terdeteksi seimbang sempurna (hijau).
4. **Bypass Symlink & Integrasi Logo Kustom:**
   - Menambahkan custom rewrite rule pada file `.htaccess` utama di Hostinger untuk mem-bypass error fungsi `symlink()` dan `exec()` yang dinonaktifkan oleh server hosting, memungkinkan pemuatan aset dari folder storage secara langsung dan aman.
   - Mengintegrasikan logo kustom BUMDes di sebelah kiri atas sidebar (`sidebar-content.blade.php`) dan halaman login (`login.blade.php`) secara dinamis berdasarkan data database.
5. **Pengujian Otomatis Lulus 100%:** Menambahkan test case komprehensif di `AssetAndBalanceTest.php` untuk menguji integrasi saldo awal dan memastikan kelulusan pengujian unit lokal.

---

## 🚀 Rencana Pengembangan Mendatang (Future Roadmap)

- *Seluruh rencana pengembangan fase awal, optimalisasi saldo awal, dan fitur cetak transaksional telah diselesaikan secara penuh.*

---

## 🌐 Rencana Hosting & Deployment (Hostinger & Rumahweb) - (SELESAI 100%)

Berikut adalah langkah-langkah detail yang telah diselesaikan untuk meng-hosting aplikasi Keuangan BUMDes secara live pada domain utama:

### 1. Persiapan File Aplikasi (Komputer Lokal)
- [x] Mengompilasi aset tampilan frontend (Vite) menggunakan perintah `npm run build`.
- [x] Membuat arsip kompresi `bumdes.zip` yang mencakup folder-folder penting (`app`, `bootstrap`, `config`, `database`, `public` dengan hasil build, `resources`, `routes`, `storage`, `vendor`, file `artisan`, `composer.json`, dll).
- [x] Mengecualikan folder `node_modules` dan `.git` agar ukuran file ZIP tetap ringan dan cepat diunggah.

### 2. Pengaturan di Hostinger hPanel
- [x] Membuat database MySQL baru (mencatat nama database, user, dan password database).
- [x] Membuka **File Manager** -> masuk ke folder `public_html` -> mengunggah file `bumdes.zip`.
- [x] Mengekstrak file `bumdes.zip` langsung di dalam folder `public_html`.
- [x] Mengubah folder utama website (Document Root) dari `/public_html` ke `/public_html/public` pada menu Website -> Ubah Folder Utama di Hostinger hPanel.

### 3. Konfigurasi Produksi (.env)
- [x] Membuat atau mengedit file `.env` di File Manager Hostinger.
- [x] Menyesuaikan nilai berikut:
  ```env
  APP_ENV=production
  APP_DEBUG=false
  APP_URL=https://bumdespusparaja.my.id
  ```
- [x] Memasukkan nama database, user, dan password database baru yang telah dibuat di Hostinger.

### 4. Sinkronisasi Database (Migrasi) & File Uploads (Storage Link Bypass)
- [x] Mengekspor database MySQL lokal saat ini ke file `.sql` via phpMyAdmin lokal.
- [x] Mengimpor file `.sql` tersebut ke database Hostinger melalui phpMyAdmin Hostinger.
- [x] Memasang bypass `.htaccess` di server untuk mengarahkan `/storage/` secara internal ke `storage/app/public/` tanpa tautan simbolik (*symlink*) fisik.
- [x] Melakukan uji coba login, profil logo kustom, dashboard seimbang sempurna, dan transaksi langsung pada domain utama `https://bumdespusparaja.my.id`.


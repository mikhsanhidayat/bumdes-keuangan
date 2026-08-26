# Product Requirements Document (PRD)

## Sistem Informasi Pengelolaan Keuangan BUMDes

**Versi:** 1.0  
**Status:** Final untuk tahap perencanaan MVP  
**Tahun buku:** 1 Januari–31 Desember  

---

## 1. Ringkasan Produk

Sistem Informasi Pengelolaan Keuangan BUMDes adalah aplikasi web untuk membantu BUMDes mencatat pemasukan dan pengeluaran, mengelola bukti transaksi, memantau kas, serta menghasilkan buku kas, rekap bulanan, laporan laba rugi, dan neraca sederhana.

Sistem dirancang untuk pengguna yang tidak harus memahami jurnal debit–kredit. Bendahara cukup mencatat transaksi dan data pendukung, kemudian sistem menyusun laporan secara otomatis. Sistem mendukung beberapa unit usaha, walaupun versi awal hanya menggunakan satu sumber kas.

## 2. Latar Belakang

Pencatatan keuangan BUMDes saat ini menggunakan format lembar kerja yang terdiri atas kategori pemasukan dan pengeluaran, catatan harian, rekap bulanan, laba rugi tahunan, neraca, serta identitas BUMDes. Proses manual berisiko menimbulkan kesalahan perhitungan, perubahan data lama tanpa riwayat, kehilangan bukti transaksi, dan keterlambatan penyusunan laporan.

Aplikasi dibutuhkan untuk menstandarkan pencatatan, mengunci transaksi yang telah dicatat, menyimpan jejak aktivitas, dan menyediakan laporan yang dapat dicetak atau diekspor.

## 3. Tujuan

- Mempermudah pencatatan pemasukan dan pengeluaran harian.
- Menghasilkan rekap dan laporan secara otomatis.
- Menyimpan bukti transaksi secara terpusat.
- Menjaga transaksi lama agar tidak dapat diubah atau dihapus langsung.
- Menyediakan mekanisme koreksi tanpa menghilangkan riwayat transaksi.
- Memisahkan laporan berdasarkan unit usaha.
- Memudahkan direktur dan perangkat desa memantau kondisi keuangan BUMDes.

## 4. Ruang Lingkup MVP

Fitur yang termasuk versi pertama:

1. Autentikasi dan pengaturan hak akses.
2. Identitas BUMDes dan data penandatangan.
3. Pengelolaan pengguna.
4. Pengelolaan unit usaha.
5. Pengelolaan kategori pemasukan dan pengeluaran.
6. Pencatatan transaksi pemasukan dan pengeluaran.
7. Unggah dan pengelolaan bukti transaksi.
8. Transaksi koreksi melalui pembalik dan transaksi pengganti.
9. Buku kas dan rekap keuangan.
10. Laporan laba rugi sederhana.
11. Pengelolaan saldo neraca, aset, kewajiban, dan modal.
12. Neraca sederhana.
13. Cetak serta ekspor PDF dan Excel.
14. Dashboard ringkasan.
15. Audit log atau riwayat aktivitas.

## 5. Pengguna dan Hak Akses

| Peran | Hak akses utama |
|---|---|
| Super Admin | Mengelola seluruh data, akun, identitas BUMDes, unit usaha, kategori, transaksi, saldo neraca, laporan, dan audit log. |
| Direktur/Ketua BUMDes | Melihat dashboard dan seluruh laporan, mengunduh laporan, melihat transaksi dan bukti, serta melihat riwayat aktivitas. Tidak ada persetujuan transaksi pada MVP. |
| Petugas Keuangan/Bendahara | Mencatat transaksi, membuat koreksi, mengunggah bukti, mengelola data keuangan, serta membuat dan mengunduh laporan. |
| Perangkat Desa/Pengawas | Hanya melihat dashboard, transaksi, bukti, dan laporan serta mengunduh laporan. |

Setiap pengguna memiliki akun sendiri agar setiap tindakan dapat diketahui pelakunya. Hak akses rinci diterapkan pada sisi antarmuka dan server.

## 6. Alur Utama Sistem

### 6.1 Pencatatan transaksi

1. Bendahara memilih unit usaha.
2. Bendahara memilih jenis transaksi: pemasukan atau pengeluaran.
3. Bendahara mengisi tanggal, kategori, nominal, sumber/tujuan dana, nomor bukti, pihak terkait, uraian, dan catatan.
4. Bendahara mengunggah foto nota/kuitansi atau dokumen PDF jika tersedia.
5. Sistem memvalidasi data dan menyimpan transaksi.
6. Transaksi langsung berstatus **Tercatat**, memengaruhi saldo kas, dan masuk ke laporan tanpa proses persetujuan.
7. Transaksi yang telah tercatat dikunci dan tidak dapat diedit atau dihapus langsung.

### 6.2 Koreksi transaksi

1. Bendahara membuka transaksi yang salah dan memilih **Buat Koreksi**.
2. Bendahara mengisi alasan koreksi.
3. Sistem membuat transaksi pembalik dengan nilai berlawanan dan referensi ke transaksi lama.
4. Sistem membuat transaksi pengganti berdasarkan data yang benar.
5. Transaksi lama, pembalik, dan pengganti saling terhubung serta tetap tersimpan.
6. Semua proses dicatat dalam audit log.

Koreksi hanya dapat dilakukan oleh Bendahara atau Super Admin. Transaksi koreksi tidak dapat dikoreksi dengan edit langsung; koreksi lanjutan harus menggunakan mekanisme yang sama.

### 6.3 Penyusunan laporan

1. Pengguna memilih periode dan, jika diperlukan, unit usaha.
2. Sistem mengambil seluruh transaksi tercatat dan koreksi pada periode tersebut.
3. Sistem menghitung saldo, rekap kategori, pendapatan, beban, dan laba/rugi.
4. Untuk neraca, sistem menggabungkan kas hasil transaksi dengan data aset, kewajiban, dan modal pada tanggal pelaporan.
5. Pengguna melihat, mencetak, atau mengekspor laporan.

## 7. Kebutuhan Fungsional

### 7.1 Autentikasi

- Login menggunakan email/username dan kata sandi.
- Logout dan perubahan kata sandi.
- Admin dapat mengaktifkan atau menonaktifkan akun.
- Sistem membatasi menu dan tindakan sesuai peran.
- Sesi pengguna berakhir setelah periode tidak aktif yang ditentukan.

### 7.2 Identitas BUMDes

Data yang dapat dikelola:

- Nama BUMDes.
- Nomor badan hukum bila ada.
- Alamat, desa, kecamatan, kabupaten/kota, dan provinsi.
- Nomor telepon, email, dan logo.
- Nama direktur/ketua dan bendahara.
- Jabatan serta NIP/NIK bila diperlukan.
- Gambar tanda tangan PNG secara opsional.
- Tempat dan tanggal penerbitan laporan.

Jika gambar tanda tangan tidak tersedia, laporan menampilkan ruang tanda tangan manual.

### 7.3 Unit usaha

- Super Admin dapat menambah, mengubah, dan menonaktifkan unit usaha.
- Contoh: Pertanian dan Ketahanan Pangan, Peternakan, Perdagangan, Pariwisata, Penyewaan, dan Pengelolaan Sampah.
- Unit yang sudah digunakan tidak boleh dihapus permanen.
- Setiap transaksi wajib terkait dengan satu unit usaha.
- Laporan dapat ditampilkan untuk satu unit atau gabungan seluruh unit.

### 7.4 Kategori transaksi

- Kategori memiliki nama, kode opsional, jenis pemasukan/pengeluaran, deskripsi, dan status aktif.
- Kategori dapat ditambah dan diubah sebelum digunakan.
- Kategori yang sudah pernah digunakan tidak boleh dihapus permanen atau diubah identitas utamanya.
- Kategori yang sudah digunakan hanya dapat dinonaktifkan.
- Kategori nonaktif tetap tampil pada laporan lama tetapi tidak dapat dipilih untuk transaksi baru.

### 7.5 Transaksi

Data minimal transaksi:

- Nomor transaksi otomatis dan unik.
- Tanggal transaksi.
- Unit usaha.
- Jenis dan kategori transaksi.
- Uraian.
- Nominal lebih besar dari nol.
- Nomor bukti.
- Nama pihak yang membayar atau menerima.
- Catatan tambahan.
- Lampiran foto nota/kuitansi atau PDF.
- Pembuat dan waktu pencatatan.
- Status transaksi.
- Referensi koreksi jika ada.

Sistem menggunakan satu kas pada MVP. Pemasukan menambah kas dan pengeluaran mengurangi kas. Sistem memberi peringatan jika pengeluaran melebihi saldo kas; keputusan apakah transaksi tetap boleh disimpan harus dikonfigurasi oleh Super Admin, dengan nilai awal **tidak diizinkan**.

### 7.6 Bukti transaksi

- Mendukung JPG, JPEG, PNG, dan PDF.
- Dapat melihat pratinjau atau mengunduh lampiran.
- Sistem membatasi ukuran dan jenis berkas.
- Lampiran transaksi terkunci mengikuti transaksi.
- Koreksi dapat memiliki bukti dan catatannya sendiri.

### 7.7 Dashboard

Dashboard menampilkan sesuai hak akses:

- Saldo kas saat ini.
- Total pemasukan dan pengeluaran bulan berjalan.
- Laba/rugi tahun berjalan.
- Grafik pemasukan dan pengeluaran bulanan.
- Ringkasan per unit usaha.
- Transaksi terbaru.
- Peringatan data laporan atau bukti yang belum lengkap.

### 7.8 Buku kas dan rekap

Sistem menyediakan:

- Buku kas harian.
- Rekap bulanan berdasarkan kategori.
- Rekap tahunan.
- Rekap rentang tanggal tertentu.
- Rekap per unit usaha dan gabungan.
- Saldo awal, mutasi pemasukan, mutasi pengeluaran, dan saldo akhir.

### 7.9 Laba rugi sederhana

- Dihitung dari kategori pemasukan sebagai pendapatan dan kategori pengeluaran operasional sebagai beban.
- Dapat ditampilkan bulanan, tahunan, rentang tanggal, dan per unit usaha.
- Rumus utama: **Laba/Rugi = Total Pendapatan − Total Beban**.
- Pembelian aset tidak dicatat sebagai beban operasional apabila ditandai sebagai perolehan aset.
- Penyusutan otomatis belum termasuk MVP.

### 7.10 Aset dan saldo neraca

Neraca disusun untuk tanggal tertentu, misalnya 31 Desember 2026, dengan persamaan:

> **Total Aset = Total Kewajiban + Total Modal**

Kelompok data neraca:

- Aset lancar: kas dan persediaan.
- Aset tetap: tanah, bangunan, kendaraan, mesin/peralatan, dan aset lainnya.
- Kewajiban: utang.
- Modal: modal awal, tambahan modal, serta akumulasi laba/rugi.

Setiap aset dicatat satu per satu dengan data:

- Nama aset.
- Kelompok aset.
- Unit usaha pemilik/pengguna.
- Tanggal perolehan.
- Nilai perolehan atau nilai tercatat.
- Jumlah dan satuan.
- Kondisi.
- Keterangan.
- Status aktif/dilepas.

Contoh: kelompok **Kendaraan** dapat berisi motor operasional, mobil, atau truk. Sistem menjumlahkan seluruh nilai aset pada kelompok tersebut untuk ditampilkan pada neraca.

Kas pada neraca diambil dari saldo transaksi. Persediaan, aset nonkas, utang, dan modal dimasukkan atau disesuaikan melalui menu Saldo Neraca. Sistem menampilkan peringatan apabila neraca tidak seimbang dan memperlihatkan nilai selisihnya.

### 7.11 Laporan dan ekspor

Laporan yang tersedia:

1. Daftar kategori.
2. Buku kas harian.
3. Rekap bulanan per kategori.
4. Rekap tahunan.
5. Laporan laba rugi.
6. Neraca.
7. Daftar aset.
8. Daftar transaksi koreksi.

Setiap laporan dapat:

- Difilter berdasarkan periode dan unit usaha.
- Dilihat sebelum dicetak.
- Dicetak pada format yang rapi.
- Diekspor ke PDF dan Excel.
- Menampilkan logo serta identitas BUMDes.
- Menampilkan ruang atau gambar tanda tangan direktur dan bendahara.
- Menampilkan tanggal pembuatan serta pengguna yang menghasilkan laporan.

### 7.12 Audit log

Sistem menyimpan:

- Pengguna yang melakukan tindakan.
- Jenis tindakan.
- Data atau modul yang terpengaruh.
- Waktu tindakan.
- Nilai sebelum dan sesudah untuk perubahan data master yang relevan.
- Alasan koreksi transaksi.

Audit log hanya dapat dilihat oleh Super Admin dan Direktur, serta tidak dapat diedit melalui aplikasi.

## 8. Aturan Bisnis

1. Tahun buku dimulai 1 Januari dan berakhir 31 Desember.
2. Setiap transaksi wajib memiliki unit usaha dan kategori aktif.
3. Transaksi langsung masuk ke laporan tanpa persetujuan direktur.
4. Transaksi yang telah tercatat tidak dapat diedit atau dihapus langsung.
5. Kesalahan transaksi diperbaiki melalui transaksi pembalik dan transaksi pengganti.
6. Kategori dan unit usaha yang sudah digunakan tidak boleh dihapus permanen.
7. Satu kas digunakan bersama pada MVP, tetapi laporan tetap dapat dipisahkan per unit usaha.
8. Nominal transaksi harus lebih besar dari nol.
9. Tanggal transaksi harus berada dalam tahun buku yang aktif, kecuali Super Admin membuka periode tersebut.
10. Periode yang telah ditutup tidak menerima transaksi baru atau koreksi tanpa dibuka kembali oleh Super Admin.
11. Laporan hanya menghitung transaksi yang sah, termasuk dampak transaksi koreksi.
12. Neraca wajib menampilkan selisih jika total aset tidak sama dengan kewajiban ditambah modal.

## 9. Status Data

### Transaksi

- **Tercatat:** sah dan masuk laporan.
- **Dikoreksi:** transaksi lama yang memiliki transaksi pembalik.
- **Pembalik:** menetralkan transaksi yang salah.
- **Pengganti:** transaksi yang berisi data benar.

### Tahun/periode buku

- **Aktif:** transaksi dapat dicatat.
- **Ditutup:** transaksi baru tidak dapat dicatat.
- **Dibuka kembali:** periode ditutup yang sementara dibuka oleh Super Admin dengan alasan wajib.

## 10. Kebutuhan Nonfungsional

- Antarmuka responsif untuk laptop, tablet, dan ponsel.
- Bahasa utama: Bahasa Indonesia.
- Desain sederhana, bersih, dan mudah digunakan bendahara.
- Validasi dilakukan pada sisi pengguna dan server.
- Kata sandi disimpan dalam bentuk hash.
- Sistem melindungi dari akses tanpa izin, manipulasi input, dan unggahan berbahaya.
- Data penting harus memiliki pencadangan berkala.
- Waktu pembuatan laporan normal ditargetkan maksimal 5 detik untuk volume data MVP.
- Format nominal menggunakan Rupiah dan pemisah ribuan Indonesia.
- Tanggal dan waktu mengikuti zona Asia/Jakarta.

## 11. Struktur Menu

### Menu utama

- Dashboard
- Transaksi
  - Tambah Pemasukan
  - Tambah Pengeluaran
  - Daftar Transaksi
  - Transaksi Koreksi
- Master Data
  - Unit Usaha
  - Kategori
  - Aset
  - Saldo Neraca
- Laporan
  - Buku Kas
  - Rekap Bulanan
  - Rekap Tahunan
  - Laba Rugi
  - Neraca
  - Daftar Aset
- Pengaturan
  - Identitas BUMDes
  - Penandatangan
  - Pengguna dan Hak Akses
  - Tahun Buku
- Audit Log

Menu yang terlihat disesuaikan dengan peran pengguna.

## 12. Kriteria Penerimaan MVP

MVP dinyatakan memenuhi kebutuhan jika:

1. Empat jenis pengguna dapat login dan hanya mengakses fitur sesuai peran.
2. Admin dapat membuat unit usaha serta kategori dengan aturan penguncian data yang sudah digunakan.
3. Bendahara dapat mencatat pemasukan/pengeluaran beserta bukti transaksi.
4. Transaksi langsung memengaruhi saldo dan laporan.
5. Transaksi tercatat tidak dapat diedit atau dihapus langsung.
6. Koreksi menghasilkan transaksi pembalik dan pengganti serta menyimpan hubungan ketiganya.
7. Buku kas dan rekap kategori dapat dibuat untuk harian, bulanan, tahunan, rentang tanggal, dan unit usaha.
8. Laba rugi dihitung otomatis dari pendapatan dan beban.
9. Data motor, mobil, dan aset lain dapat dicatat satu per satu serta direkap berdasarkan kelompok aset.
10. Neraca dapat dibuat untuk tanggal tertentu dan menampilkan peringatan selisih.
11. Laporan dapat dicetak serta diekspor ke PDF dan Excel dengan identitas dan tanda tangan.
12. Aktivitas penting pengguna tersimpan dalam audit log.

## 13. Di Luar Ruang Lingkup MVP

- Jurnal umum debit–kredit lengkap.
- Buku besar dan neraca saldo akuntansi penuh.
- Rekonsiliasi otomatis dengan rekening bank.
- Banyak kas atau rekening bank.
- Persetujuan berjenjang atas transaksi.
- Perhitungan penyusutan aset otomatis.
- Perhitungan pajak otomatis.
- Penggajian.
- Pengadaan dan persediaan terintegrasi secara penuh.
- Aplikasi seluler native.

## 14. Rekomendasi Pengembangan Berikutnya

- Multi-kas dan multi-rekening bank.
- Persetujuan transaksi oleh direktur.
- Modul persediaan dengan mutasi barang.
- Penyusutan aset berdasarkan umur manfaat.
- Rekonsiliasi bank.
- Notifikasi transaksi dan penutupan periode.
- Tanda tangan elektronik yang tervalidasi.
- Jurnal akuntansi dan buku besar lengkap.

## 15. Asumsi dan Catatan Implementasi

- Saldo awal Rp1.000.000.000 pada contoh laporan harus ditentukan asalnya. Jika merupakan penyertaan/modal BUMDes dan bukan utang, nominal tersebut dicatat sebagai modal awal agar neraca seimbang.
- Kategori pemasukan dan pengeluaran final akan mengikuti daftar milik BUMDes dan dapat dimasukkan pada saat konfigurasi awal.
- Pengguna perlu memastikan apakah unggah bukti bersifat wajib untuk seluruh transaksi atau hanya transaksi tertentu. Nilai awal yang direkomendasikan adalah wajib, dengan pengecualian yang harus disertai alasan.
- Format kop, susunan tanda tangan, dan tata letak ekspor akan disesuaikan dengan contoh resmi yang disetujui pihak BUMDes.
- Teknologi, desain basis data, jadwal pengerjaan, dan pilihan hosting ditentukan pada dokumen teknis/roadmap setelah PRD disetujui.

---

**Persetujuan dokumen**  
PRD ini menjadi dasar perancangan UI/UX, basis data, pengembangan fitur, pengujian, dan penerimaan Sistem Informasi Pengelolaan Keuangan BUMDes.

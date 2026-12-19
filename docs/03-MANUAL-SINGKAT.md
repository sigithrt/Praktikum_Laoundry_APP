# Manual Singkat Operasional & Staging

## 1. Menjalankan Aplikasi di Laragon (Dev)
1. Buka Laragon dan klik **Start All** (Apache/Nginx + MySQL 8.0).
2. Pastikan database `laundry_app` dan `laundry_app_test` tersedia (collation `utf8mb4_unicode_ci`).
3. Jalankan server dev:
   ```powershell
   php artisan serve
   ```
   Akses di `http://127.0.0.1:8000` (atau `http://laundry-app.test` jika Auto Virtual Host Laragon aktif).

## 2. Panduan Singkat per Peran

### Kasir (`kasir.bpn@laundry.test`)
1. **Buka Sesi Kasir**: Buka menu **Kas & Kasir** -> masukkan modal kas awal -> klik **Buka Sesi Kasir**.
2. **Buat Order POS**: Buka **Order & POS** -> **Buat Order Baru**, cari/pilih pelanggan, tambahkan layanan (kiloan/satuan/sepatu/karpet) dan kuantitas. Nominal di layar hanya estimasi; harga resmi & nomor nota (`LDR-BPN-YYYYMMDD-000001`) dihitung server.
3. **Pembayaran**: Di halaman **Detail Order**, pilih metode bayar (**Tunai**, **Transfer**, **QRIS**), klik **DP 50%** atau **Lunas** -> **Simpan Pembayaran**.
4. **Cetak Nota**: Klik **Cetak Nota 58mm** atau **Nota 80mm** -> klik **Cetak Nota**.
5. **Serah Terima & Tutup Shift**: Order berstatus **Siap Diambil** dapat diselesaikan lewat tombol **Serah Terima (Selesai)**. Di akhir shift, buka **Kas & Kasir**, masukkan kas fisik aktual, dan klik **Tutup Sesi Kasir**.

### Operator (`operator.bpn@laundry.test`)
1. Buka **Antrean Produksi**.
2. Perbarui status item secara berurutan (`Diterima` -> `Cuci` -> `Kering` -> `Setrika` -> `Finishing` -> `QC` -> `Siap Diambil` / `Kendala`).
3. Order induk otomatis berstatus **Siap Diambil** hanya jika **seluruh** item pada order tersebut sudah `Siap Diambil`.

### Admin Cabang (`admin.bpn@laundry.test`) & Owner (`owner@laundry.test`)
1. Mengelola master **Layanan**, **Harga Khusus Cabang** (menimpa `base_price` sesuai tanggal berlaku), **Metode Bayar**, dan **Pengguna & Akses**.
2. Memantau **Laporan & Omzet** (omzet order vs kas diterima, per layanan, per metode bayar, piutang, ekspor CSV) serta **Log Audit**.
3. Khusus **Owner**: dapat mengganti cabang aktif lewat dropdown header serta melihat **Konsolidasi Semua Cabang** di Dashboard dan Laporan.

---

## 3. Checklist Persiapan Staging, Backup & Restore (Laragon Windows)

1. Salin `.env.staging.example` menjadi `.env` di lingkungan staging, isi `APP_KEY` (`php artisan key:generate`), pastikan `APP_DEBUG=false`, dan gunakan user MySQL berhak minimum (bukan `root`), misalnya `laundry_staging` dengan hak terbatas pada `laundry_app_staging.*`.
2. Jalankan migrasi awal & storage link:
   ```powershell
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
3. **Backup Database (`mysqldump` Laragon)** — gunakan flag `--result-file` agar output selalu UTF-8 (hindari operator `>` di PowerShell yang menghasilkan UTF-16LE):
   ```powershell
   & "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe" -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 --single-transaction --routines --triggers --result-file="C:\laragon\Praktikum\storage\app\backups\laundry_app_backup.sql" laundry_app
   ```
4. **Restore ke Database Staging** (lewat `cmd /c` untuk stream `<` UTF-8):
   ```powershell
   cmd /c '"C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe" -h 127.0.0.1 -P 3306 --default-character-set=utf8mb4 -u root laundry_app_staging < "C:\laragon\Praktikum\storage\app\backups\laundry_app_backup.sql"'
   ```

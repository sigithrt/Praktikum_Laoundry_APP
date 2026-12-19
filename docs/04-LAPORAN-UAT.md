# Laporan UAT (User Acceptance Testing) — Tahap 8

**Tanggal Uji:** 19 Desember 2026  
**Lingkungan Uji:** Windows + Laragon (MySQL 8.0.30, PHP 8.2.12, Laravel 12)  
**Database Test:** `laundry_app_test` | **Database Staging:** `laundry_app_staging` (user `laundry_staging`)

## 1. Ringkasan Eksekusi Pengujian Otomatis (`php artisan test`)
- **Total Suite:** **68 passed (335 assertions)** — 0 failed, 0 skipped.
- **Uji End-to-End UAT (`UatEndToEndTest`):** **1 passed (46 assertions)**.

## 2. Matriks Skenario UAT

| No | Skenario UAT | Bukti / Pengujian | Hasil |
|---|---|---|---|
| 1 | Login user aktif & penolakan user nonaktif | `BranchScopeTest`, `SecurityAuditAndComplaintTest`, `UatEndToEndTest` (`inactive@laundry.test` ditolak) | **LULUS** |
| 2 | Branch scope & isolasi antar cabang (BPN vs SMD) | `BranchScopeTest`, `OrderTest`, `ProductionTest`, `UatEndToEndTest` (kasir BPN switch ke SMD = `403`; akses order SMD = `403`/`404`) | **LULUS** |
| 3 | Order multi-item & nomor nota `lockForUpdate()` | `OrderTest`, `UatEndToEndTest` (Kiloan + Sepatu tersimpan atomik, harga browser diabaikan, nomor urut `LDR-BPN-...-000001`) | **LULUS** |
| 4 | Snapshot harga saat master layanan diubah | `OrderTest`, `UatEndToEndTest` (ubah `base_price` master tidak mengubah `unit_price` & `total_amount` order lama) | **LULUS** |
| 5 | Produksi sampai `ready` & histori status item | `ProductionTest`, `UatEndToEndTest` (1 item ready & 1 belum ready -> order tetap `processing`; semua ready -> order `ready`; serah terima -> `completed`) | **LULUS** |
| 6 | Pembayaran DP (`partial`), pelunasan (`paid`), & penolakan overpay | `PaymentTest`, `UatEndToEndTest` | **LULUS** |
| 7 | Retry pembayaran dengan `idempotency_key` sama | `PaymentTest`, `UatEndToEndTest` (tidak menggandakan baris `payments` maupun `paid_amount`) | **LULUS** |
| 8 | Cetak nota 58mm & 80mm (layout & karakter Indonesia) | `OrderTest`, `UatEndToEndTest` (`size: 58mm auto;` & `80mm`, `flex-wrap`, `Terima kasih atas kepercayaan Anda!`, `LUNAS`) | **LULUS** |
| 9 | Laporan per cabang & konsolidasi owner | `ReportAndDashboardTest`, `UatEndToEndTest` (admin BPN akses SMD = `403`; total owner = jumlah seluruh cabang) | **LULUS** |
| 10 | Audit log & komplain foto private storage | `SecurityAuditAndComplaintTest`, `UatEndToEndTest` (perubahan harga, diskon, bayar, status, cancel, cetak ulang nota; foto di disk `local`) | **LULUS** |

## 3. Verifikasi Staging, Backup & Restore

| Langkah | Hasil Verifikasi |
|---|---|
| `php artisan migrate:fresh --seed` pada `laundry_app` | **LULUS** — 20 migrasi & 8 seeder selesai tanpa error |
| `php artisan storage:link` | **LULUS** — `public/storage` tertaut ke `storage/app/public` |
| Pembuatan user MySQL minimum `laundry_staging` | **LULUS** — hanya memiliki akses pada `laundry_app_staging.*`; query ke `laundry_app.users` ditolak (`ERROR 1142`) |
| Backup via `mysqldump.exe` (`--result-file` UTF-8) | **LULUS** — dump `laundry_app_20261219.sql` berhasil dibuat |
| Restore ke `laundry_app_staging` & cek baris tabel | **LULUS** — `branches` (3), `roles` (4), `users` (7), `service_categories` (4), `services` (9), `branch_service_prices` (2), `payment_methods` (3), `customers` (4) |

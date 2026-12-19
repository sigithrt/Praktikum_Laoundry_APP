# Daftar Bug & Catatan Perbaikan (Tahap 0 – 8)

## Bug yang Ditemukan dan Sudah Diperbaiki

| ID | Tahap | Deskripsi Masalah | Penyebab | Perbaikan | Status |
|---|---|---|---|---|---|
| BUG-01 | Tahap 0 | Versi Laravel terpasang 12.x (bukan 13.x) | PHP CLI di PATH XAMPP adalah 8.2.12 (Laravel 13 membutuhkan >= 8.3) | Berjalan stabil di Laravel 12.x dengan kompatibilitas penuh fitur MVP | **Teratasi (Catatan Lingkungan)** |
| BUG-02 | Tahap 1 | `RegistrationTest` gagal (mengharapkan 200, mendapat 404) | Rute `/register` memang dinonaktifkan sesuai aturan desain | Test diperbarui untuk memverifikasi `404 Not Found` pada `/register` | **Selesai** |
| BUG-03 | Tahap 1 | `ProfileTest` gagal (`403 Forbidden`) | `UserFactory` belum mengisi `role_id` dan pivot cabang default sehingga ditolak middleware `SetActiveBranch` | `UserFactory` diperbarui untuk menetapkan role dan cabang BPN default | **Selesai** |
| BUG-04 | Tahap 3 | Migrasi `order_items` berisiko gagal FK `orders` | Timestamp `create_orders` dan `create_order_items` sama (`203304`) sehingga urutan abjad mendahulukan `order_items` | File migrasi `order_items` diganti ke timestamp `203305` | **Selesai** |
| BUG-05 | Tahap 3 | Pemanggilan method `BranchContext::current()` tidak ada | Nama method sebenarnya pada `BranchContext` adalah `getActiveBranch()` | Seluruh controller diselaraskan menggunakan `getActiveBranch()` | **Selesai** |
| BUG-06 | Tahap 6 | `ParseError` pada `selectRaw` di `ReportService::branchComparison` | Tanda kutip tunggal `'unpaid'` di dalam string kutip tunggal PHP tidak di-escape | Query dibungkus kutip ganda `"..."` dengan literal SQL kutip tunggal | **Selesai** |
| BUG-07 | Tahap 8 | Restore SQL gagal dengan error `ASCII '\0'` dari hasil `>` PowerShell | Redirection `>` di PowerShell 5.1 menulis UTF-16LE BOM | Backup menggunakan flag resmi `--result-file="..."` dengan `--default-character-set=utf8mb4` | **Selesai** |
| BUG-08 | Tahap 8 | Teks panjang pada nota 58mm berpotensi melebar pada baris flex | `.row` belum memakai `flex-wrap: wrap` dan `overflow-wrap: anywhere` | CSS pada `resources/views/orders/receipt.blade.php` diperbarui agar aman di kertas 58mm & 80mm | **Selesai** |

## Catatan & Kendala Terbuka
1. **Git Push ke GitHub (`origin/main`)**: Commit lokal tersimpan lengkap di branch `main`, namun `git push origin main` sebelumnya gagal karena autentikasi GitHub (`Invalid username or token. Password authentication is not supported for Git operations`). Diperlukan pembaruan Personal Access Token (PAT) atau Git Credential Manager sebelum melakukan `git push origin main`.
2. **Fitur Di Luar MVP (Tidak Dikerjakan Sesuai Ruang Lingkup)**: Inventori/stok bahan, transfer order antar cabang, refund kompleks, poin/deposit member, kurir antar-jemput, gateway WhatsApp/QRIS otomatis, payroll, portal pelanggan, dan akuntansi double-entry.

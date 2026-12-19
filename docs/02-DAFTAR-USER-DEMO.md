# Daftar Akun Demo & Matriks Hak Akses

Registrasi publik (`/register`) dinonaktifkan. Seluruh akun dibuat oleh `owner` atau `admin_cabang` melalui menu **Pengguna & Akses** atau `UserSeeder`.

## Akun Demo Hasil Seed (`php artisan db:seed`)

Password untuk seluruh akun demo: `password`

| Nama | Email | Role | Cabang Terdaftar | Status | Kegunaan Uji |
|---|---|---|---|---|---|
| Owner Laundry | `owner@laundry.test` | `owner` | BPN (default), SMD, BJM | Aktif | Konsolidasi semua cabang, switch cabang, master data, laporan, audit, user |
| Admin Balikpapan | `admin.bpn@laundry.test` | `admin_cabang` | BPN (default) | Aktif | Operasional, master, laporan & user khusus cabang BPN |
| Kasir Balikpapan | `kasir.bpn@laundry.test` | `kasir` | BPN (default) | Aktif | Input order POS BPN, pembayaran, buka/tutup kasir, serah terima, komplain |
| Kasir Samarinda | `kasir.smd@laundry.test` | `kasir` | SMD (default) | Aktif | Uji isolasi data antar cabang (BPN vs SMD) |
| Operator Balikpapan | `operator.bpn@laundry.test` | `operator` | BPN (default) | Aktif | Antrean produksi, update status item (`washing` -> `ready`), QC |
| Admin Banjarmasin | `admin.bjm@laundry.test` | `admin_cabang` | BJM (default) | Aktif | Operasional khusus cabang BJM |
| Kasir Nonaktif | `inactive@laundry.test` | `kasir` | BPN (default) | **Nonaktif** | Uji penolakan login & akses middleware untuk akun nonaktif |

## Matriks Gate & Policy

| Gate / Izin | `owner` | `admin_cabang` | `kasir` | `operator` | Catatan |
|---|---|---|---|---|---|
| `orders.view` | Ya (cabang aktif) | Ya (cabangnya) | Ya (cabangnya) | Ya (cabangnya) | Dibatasi `BranchScope` & `OrderPolicy` |
| `orders.create` | Ya | Ya | Ya | Tidak | — |
| `orders.cancel` | Ya | Ya | Ya | Tidak | Hanya status `received`/`processing` |
| `payments.create` | Ya | Ya | Ya | Tidak | Validasi sisa tagihan + `idempotency_key` |
| `reports.export` | Ya (lintas cabang) | Ya (cabangnya saja) | Tidak | Tidak | Admin cabang mengakses cabang lain -> `403` |
| `users.manage` | Ya | Ya (non-owner cabangnya) | Tidak | Tidak | Admin cabang tidak bisa membuat role `owner` |
| Produksi item (`ChangeItemStatus`) | Ya | Ya | Tidak | Ya | Hanya melalui `ChangeItemStatus` action |
| Void pembayaran (`VoidPayment`) | Ya | Ya | Tidak | Tidak | Sesi kasir `closed` tidak boleh di-void |

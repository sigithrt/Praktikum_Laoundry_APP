# ERD MVP — Aplikasi Laundry Multi-Cabang

Seluruh tabel menggunakan `id` sebagai primary key (kecuali pivot `user_branch` yang memakai composite primary key `(user_id, branch_id)`), penamaan `snake_case` bahasa Inggris, tipe uang `unsigned bigint` (rupiah bulat), kuantitas `DECIMAL(12,3)`, serta foreign key `ON DELETE RESTRICT` untuk menjaga integritas data transaksi.

## Diagram Relasi (Mermaid)

```mermaid
erDiagram
    branches ||--o{ user_branch : "memiliki akses"
    users ||--o{ user_branch : "ditugaskan ke"
    roles ||--o{ users : "memiliki"

    service_categories ||--o{ services : "mengelompokkan"
    branches ||--o{ branch_service_prices : "tarif khusus"
    services ||--o{ branch_service_prices : "memiliki tarif"

    branches ||--o{ document_sequences : "penomoran harian"
    branches ||--o{ orders : "menerima"
    customers ||--o{ orders : "memesan"
    users ||--o{ orders : "membuat"

    orders ||--o{ order_items : "terdiri dari"
    services ||--o{ order_items : "referensi layanan"
    order_items ||--o{ item_status_histories : "histori proses"
    users ||--o{ item_status_histories : "diubah oleh"

    branches ||--o{ cash_sessions : "sesi kasir"
    users ||--o{ cash_sessions : "dibuka oleh"

    orders ||--o{ payments : "dibayar lewat"
    branches ||--o{ payments : "cabang transaksi"
    cash_sessions ||--o{ payments : "opsional shift"
    payment_methods ||--o{ payments : "metode bayar"
    users ||--o{ payments : "diterima oleh"

    orders ||--o{ complaints : "keluhan"
    order_items ||--o{ complaints : "opsional item"
    users ||--o{ complaints : "ditangani oleh"

    users ||--o{ audit_logs : "aktor"
    branches ||--o{ audit_logs : "konteks cabang"
```

## Ringkasan 17 Tabel Bisnis MVP

| No | Tabel | Kolom Kunci & Aturan |
|---|---|---|
| 1 | `branches` | `code` (unique: BPN, SMD, BJM), `name`, `timezone`, `is_active` |
| 2 | `roles` | `name` (unique: `owner`, `admin_cabang`, `kasir`, `operator`), `description` |
| 3 | `users` | Bawaan Breeze + `role_id` (FK `roles`), `is_active` |
| 4 | `user_branch` | PK `(user_id, branch_id)`, `is_default` |
| 5 | `customers` | `name`, `phone` (indexed), `address`, `type` (`umum`/`member`/`korporat`), `notes` |
| 6 | `service_categories` | `name`, `description`, `is_active` (Kiloan, Satuan, Sepatu, Karpet) |
| 7 | `services` | `category_id`, `code` (unique), `name`, `unit`, `base_price`, `minimum_quantity` (`DECIMAL(12,3)`), `quantity_step` (`DECIMAL(12,3)`), `estimated_hours`, `is_active` |
| 8 | `branch_service_prices` | `branch_id`, `service_id`, `price`, `effective_from`, `effective_until`, `is_active`, unique `(branch_id, service_id, effective_from)` |
| 9 | `payment_methods` | `code`, `name`, `type` (`cash`/`transfer`/`qris`), `is_active` |
| 10 | `document_sequences` | `branch_id`, `type`, `seq_date`, `last_number`, unique `(branch_id, type, seq_date)` |
| 11 | `orders` | `branch_id`, `customer_id`, `order_number` (unique `LDR-{CODE}-{YYYYMMDD}-{000001}`), `status`, `payment_status`, `subtotal`, `discount_amount`, `additional_fee`, `total_amount`, `paid_amount`, `created_by`, `cancelled_at`, `cancel_reason`; index `(branch_id, received_at)` & `(branch_id, status)` |
| 12 | `order_items` | `order_id`, `service_id`, `service_name_snapshot`, `unit_snapshot`, `quantity` (`DECIMAL(12,3)`), `unit_price`, `subtotal`, `status`, `item_notes` |
| 13 | `item_status_histories` | `order_item_id`, `from_status`, `to_status`, `note`, `changed_by`, `created_at` |
| 14 | `cash_sessions` | `branch_id`, `user_id`, `opened_at`, `closed_at`, `opening_cash`, `expected_cash`, `actual_cash`, `difference_amount` (signed `bigint`), `status` (`open`/`closed`) |
| 15 | `payments` | `order_id`, `branch_id`, `cash_session_id` (nullable), `payment_method_id`, `payment_number` (unique), `amount`, `paid_at`, `reference_number`, `status` (`valid`/`void`), `received_by`, `idempotency_key` (unique) |
| 16 | `audit_logs` | `user_id`, `branch_id`, `action`, `subject_type`, `subject_id`, `old_values` (JSON), `new_values` (JSON), `ip_address`, `user_agent`, `created_at` |
| 17 | `complaints` | `order_id`, `order_item_id` (nullable), `description`, `status` (`open`/`investigating`/`resolved`/`rejected`), `resolution`, `photo_path`, `handled_by` |

# ILM Sponsorship Manager

Plugin WordPress berbasis *idempotency-first* untuk mengelola sistem sponsorship ILM Tours yang terintegrasi dengan produk WooCommerce, mulai dari pencatatan dana sponsor, pengajuan permintaan, alokasi unit, hingga pemenuhan akses ke penyedia eksternal (seperti Tutor LMS dan FooEvents).

## Fitur Utama

- **Contributions** — Mencatat dana/unit sponsorship yang masuk melalui WooCommerce secara aman.
- **Requests** — Menerima pengajuan sponsorship dari pengguna dengan pengecekan kelayakan (*eligibility*) untuk mencegah duplikasi.
- **Allocations** — Mesin alokasi atomik berbasis transaksi untuk mendistribusikan unit yang tersedia ke pengajuan yang disetujui.
- **Entitlements & Fulfillment** — Lapisan eksekusi ke penyedia eksternal dengan pengecekan `check_existing()` sebelum mengubah status.
- **Manual Fulfillment Workflow** — Antarmuka admin untuk menyelesaikan entitlement berstatus `failed_permanent` dengan catatan audit dan `external_reference`.
- **Notifications** — Notifikasi email HTML berbasis event untuk sponsor, penerima, dan admin.
- **Refund Reconciliation** — Rekonsiliasi refund WooCommerce secara idempoten. Mengubah status menjadi `refunded_review` bila refund memotong unit yang sudah dialokasikan, tanpa mencabut akses pengguna secara otomatis.
- **REST API & Webhooks** — Endpoint headless di namespace `/wp-json/ilm-sponsorship/v1` dengan verifikasi tanda tangan HMAC SHA256 untuk webhook masuk.
- **WP-CLI** — Perintah CLI untuk inspeksi status dan pengujian internal.

## Arsitektur Data

Alur data berjalan searah dalam empat domain utama:

```text
Contribution
      ↓
Allocation  ←  Request
      ↓
Entitlement
      ↓
External Fulfillment
```

Detail lengkap arsitektur dapat dilihat pada [ARCHITECTURE.md](ARCHITECTURE.md) dan riwayat perubahan pada [CHANGELOG.md](CHANGELOG.md).

## Struktur Folder

```text
ilm-sponsorship-manager/
├── ilm-sponsorship-manager.php   # Entry point plugin & registrasi hook aktivasi
├── ARCHITECTURE.md               # Dokumentasi arsitektur domain & rekonsiliasi
├── CHANGELOG.md                  # Catatan perubahan versi
├── admin/                        # Halaman & tabel admin (Dashboard, Allocations, Quota, Refund Reviews, dll.)
├── includes/                     # Core engine (Activator, Allocation, Approval, REST API, Webhooks, CLI, Logger)
│   └── integrations/             # Integrasi WooCommerce & halaman My Account
├── public/                       # Shortcode frontend
└── templates/                    # Template halaman produk WooCommerce (single & variable)
```

## Instalasi & Persyaratan

- WordPress dengan PHP 8.0+
- WooCommerce aktif (plugin diinisialisasi setelah `plugins_loaded`)

Langkah instalasi:
1. Upload folder `ilm-sponsorship-manager` ke direktori `/wp-content/plugins/`.
2. Aktifkan plugin melalui menu **Plugins** di WordPress Admin.
3. Tabel database dan migrasi akan dijalankan secara otomatis saat aktivasi.

## Penggunaan

### Shortcode

- `[ilm_sponsorship_request_form]` — Menampilkan formulir pengajuan sponsorship di halaman frontend.

### REST API (`/wp-json/ilm-sponsorship/v1`)

| Endpoint | Method | Fungsi |
| --- | --- | --- |
| `/contributions`, `/contributions/{id}` | `GET` | Melihat daftar atau detail kontribusi |
| `/requests`, `/requests/{id}` | `GET` | Melihat daftar atau detail pengajuan |
| `/allocations`, `/allocations/{id}` | `GET` | Melihat daftar atau detail alokasi |
| `/allocations/{id}/cancel` | `POST` | Membatalkan alokasi |
| `/entitlements`, `/entitlements/{id}` | `GET` | Melihat daftar atau detail entitlement |
| `/entitlements/{id}/retry` | `POST` | Mengulangi proses fulfillment |
| `/entitlements/{id}/resolve` | `POST` | Menyelesaikan fulfillment secara manual |
| `/refund-reviews` | `GET` | Melihat daftar review refund |
| `/refund-reviews/{id}/dismiss` | `POST` | Mengabaikan peringatan refund |
| `/refund-reviews/{id}/revocation` | `POST` | Menindaklanjuti pencabutan akses terkait refund |
| `/webhooks/receive` | `POST` | Penerima webhook dengan validasi `X-ILM-Signature`, `X-ILM-Timestamp`, dan `X-ILM-Idempotency-Key` |

### WP-CLI

```bash
wp ilm sponsorship status
wp ilm sponsorship create_test_contribution
```

## Catatan Keamanan

- **Webhook Secret:** Nilai `DEFAULT_SECRET` di `includes/class-webhooks.php` hanyalah placeholder untuk pengembangan lokal. Pada lingkungan produksi, **wajib** override menggunakan filter `ilm_sponsorship_webhook_secret` dengan secret kuat yang disimpan di `wp-config.php` atau environment variable:

```php
add_filter( 'ilm_sponsorship_webhook_secret', function () {
    return defined( 'ILM_WEBHOOK_SECRET' ) ? ILM_WEBHOOK_SECRET : '';
} );
```

- Jangan pernah commit credential API, token, file dump database, atau log produksi ke repository.
- Seluruh aksi perubahan state dilindungi nonce, capability check, sanitasi input, serta pencatatan audit log (tanpa menyimpan password atau API key).

# TRACKING PENGIRIMAN — SHOESHOP.ID

Terakhir diperbarui: 15 November 2026
Status: **Tahap 1 & 2 selesai** — tracker internal + siap sambung provider (tahap 3 & 4)

---

## 1. Keputusan arsitektur (ringkas)

| Keputusan | Alasan |
| --- | --- |
| **Resi sebagai kunci utama**, bukan pihak ketiga | Data tracking tetap milik sendiri; provider hanya sumber update |
| **Tidak scraping situs kurir** | Kena blokir bot, rate limit IP, melanggar ToS, rusak tiap ganti layout |
| **Tahap produksi dikelola sendiri** | Custom order ±7 hari; kurir tidak tahu status "cutting/jahit/soling" |
| **Halaman baca DB, bukan API** | Kuota provider hemat, halaman cepat, tetap jalan walau API down |
| **Status dinormalisasi ke enum** | Ganti provider tanpa ubah UI |
| **Deep-link kurir sebagai fallback** | Customer tetap bisa lacak walau provider mati/belum dikonfigurasi |

---

## 2. Yang sudah jadi (tahap 1 & 2)

### Database
- `database/migrations/2026_11_15_000001_create_order_shipments_and_tracking_events.php`
  - `orders.production_stage` (enum string) + `orders.production_stage_updated_at`
  - Tabel `order_shipments`: provider, courier, service, tracking_number, status, shipping_cost, tujuan, shipped_at, delivered_at, last_synced_at, sync_failures, last_sync_error, provider_payload
  - Tabel `order_tracking_events`: status, description, location, occurred_at, source, dedupe_key (unique per shipment), raw
- Unique `(order_shipment_id, dedupe_key)` → event ganda tidak bisa masuk

### Domain
- `app/Enums/ProductionStage.php` — 9 tahap: `queued → cutting → stitching → soling → qc → ready_to_ship → shipped → delivered` (+ `returned`), lengkap dengan `label()`, `description()`, `timeline()`, `isAtLeast()`, `fromLegacyOrderStatus()`
- `app/Enums/ShipmentStatus.php` — `pending, picked_up, in_transit, out_for_delivery, delivered, failed, returned`
- `app/Models/OrderShipment.php`, `app/Models/OrderTrackingEvent.php`
- `Order::shipment()` (hasOne) + cast `production_stage`

### Service & provider
- `app/Shipping/ShipmentTracker.php` — satu pintu untuk: `assign()`, `updateStatus()`, `advanceProduction()`, `sync()`, `recordEvent()`, `timelinePayload()`
- `app/Shipping/TrackingProvider.php` — **interface** (contract)
- `app/Shipping/TrackingResult.php` — DTO hasil
- `app/Shipping/ManualProvider.php` — default, tanpa API
- `app/Shipping/BiteshipProvider.php` — **stub siap isi**
- `app/Shipping/KiriminAjaProvider.php` — **stub siap isi**
- `app/Shipping/ShippingTrackingManager.php` — pemilih provider
- `app/Shipping/ShippingConfig.php` — courier, deep-link, normalisasi status
- `config/shipping.php` — semua konfigurasi di satu tempat

### Command & scheduler
| Command | Fungsi |
| --- | --- |
| `php artisan shipping:assign {invoice} --courier=jne --service=REG --resi=XXX` | Simpan kurir + resi |
| `php artisan shipping:status {invoice} in_transit --note="..." --location="..."` | Ubah status + catat timeline |
| `php artisan shipping:stage {invoice} soling` | Ubah tahap produksi |
| `php artisan shipping:sync [--order=] [--force]` | Tarik dari provider (aman walau provider manual) |
| `php artisan shipping:backfill [--dry-run]` | Isi `production_stage` untuk order lama dari kolom `status` |
| `php artisan admin:make {email} [--revoke]` | Beri/cabut akses panel admin |

`routes/console.php`: `shipping:sync` tiap 30 menit, `withoutOverlapping()`, hanya jalan kalau `SHIPPING_TRACKING_SYNC=true`.

### UI
- `OrderDashboard.jsx`: timeline 8 tahap dari server + kartu **Pengiriman** (ekspedisi, resi, tanggal serah, tombol "Lacak di situs {kurir}", riwayat event) + info sumber tracking
- `static/store.js`: `PRODUCTION_STAGES` + `buildTracking()` supaya build statis tetap konsisten
- `static/App.jsx`: order lama tanpa data tracking otomatis dilengkapi
- `Admin/Orders.jsx`: panel internal `/admin/orders` — daftar order, filter tahap/pencarian, form pengiriman, form status + riwayat, form tahap produksi. Hanya ada di jalur Laravel (butuh DB), bukan di build statis.

---

## 3. Referensi biaya provider (dicek 15 Nov 2026, situs resmi)

| Provider | Biaya tetap | Catatan |
| --- | --- | --- |
| **Manual** | Rp0 | Resi input sendiri; tracking lewat deep-link kurir |
| **Biteship Starter** | Rp0/bln | 100 kiriman, 3 kurir, label+COD+tracking; **Shipping Label API tidak ada**, kuota API 0 (Rates Rp5 / Tracking Rp10 / Maps Rp2 per request) |
| **Biteship Grow** | Rp149.000/bln | 2.000 kiriman, 10 kurir, Shipping Label API, kuota 10.000 Rates + 2.000 Tracking |
| **Biteship Scale** | Rp999.000/bln | 10.000 kiriman, branded tracking page |
| **KiriminAja** | Rp0/bln | Bayar per transaksi (selisih tarif), pickup + label + tracking + COD + retur |

**Estimasi beban API** (30 order aktif, polling 1×/jam): ±900 request/bulan → masuk kuota Grow. Tanpa cache/penjadwalan dan polling tiap buka halaman bisa 40.000+/bulan.

---

## 4. Yang perlu KAMU lakukan berikutnya

### P0 — Wajib, sebelum fitur ini berguna
1. ~~**Jalankan migrasi**~~ **SUDAH DIJALANKAN (15 Nov 2026)** di PostgreSQL lokal:
   ```
   php artisan migrate --force
   php artisan db:seed --force
   ```
   Konfigurasi lokal sekarang: `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=shoesshop`, `DB_USERNAME=postgres` (lihat `.env`).
   Catatan: DB produksi InfinityFree (`sql202.infinityfree.com`) **tidak bisa diakses dari luar server mereka** (kebijakan free tier, tanpa SSH). Pakai prosedur di bagian "Migrasi ke produksi" di bawah. Backup config lama ada di `.env.backup-infinityfree`.
2. **Migrasi schema ke produksi (InfinityFree)** — pakai file SQL MySQL yang sudah disiapkan:
   ```
   database/production/2026_11_15_000001_tracking_mysql.sql
   ```
   Langkah: login InfinityFree → phpMyAdmin → pilih database `if0_43271643_shoesshop` → tab **SQL** → tempel seluruh isi file → **Go**. File aman dijalankan ulang (idempotent) dan sudah diuji di MariaDB 10.4 (versi yang dipakai InfinityFree). Isinya: 2 kolom baru di `orders`, tabel `order_shipments`, `order_tracking_events`, backfill data lama, dan penanda di tabel `migrations`.
   Ingat: `.env` **di server** tetap memakai MySQL InfinityFree; jangan ikut meng-upload `.env` lokal (pgsql).
3. **Backfill order lama di lokal** (kalau ada order sebelum fitur ini):
   ```
   php artisan shipping:backfill --dry-run
   php artisan shipping:backfill
   ```
   Di produksi, langkah ini sudah termasuk di file SQL bagian 4.
4. **Tambah cron scheduler di server** (kalau nanti sync diaktifkan):
   ```
   * * * * * cd /path-proyek && php artisan schedule:run >> /dev/null 2>&1
   ```
5. **Set data pengiriman order pertama**:
   ```
   php artisan shipping:assign INV/20261115/00001 --courier=jne --service=REG --resi=JNE123456
   php artisan shipping:stage INV/20261115/00001 ready_to_ship
   ```
   Resi otomatis dibersihkan (spasi dibuang, huruf besar) dan divalidasi 6–40 karakter alfanumerik/tanda hubung.

### P1 — Sambungkan provider (tahap 3)
4. **Pilih provider**: KiriminAja (nol biaya tetap) atau Biteship Grow (Rp149k, tooling lebih lengkap).
5. **Isi `.env`**:
   ```
   SHIPPING_TRACKING_PROVIDER=biteship   # atau kiriminaja
   BITESHIP_API_KEY=...
   SHIPPING_TRACKING_SYNC=true
   ```
6. **Lengkapi stub provider**: file `app/Shipping/BiteshipProvider.php` / `KiriminAjaProvider.php`
   - Sesuaikan endpoint di `track()`
   - Sesuaikan `mapResponse()` dengan bentuk JSON asli vendor
   - Isi `createShipment()` (generate AWB) kalau ingin resi otomatis
   - Uji: `php artisan shipping:sync --force --order=INV/...`

### P2 — Kelengkapan operasional
7. ~~**Panel admin untuk staff**~~ **SUDAH ADA**: `/admin/orders` (login sebagai user `is_admin`). Berisi daftar order, filter tahap, form kurir/resi, form status + lokasi, dan form tahap produksi. Aktifkan admin: `php artisan admin:make email@kamu.com`.
8. ~~**Validasi nomor resi**~~ **SUDAH ADA**: 6–40 karakter alfanumerik/tanda hubung, spasi otomatis dibuang, huruf besar. Berlaku di artisan maupun panel admin.
9. **Notifikasi ke customer** saat status berubah (WhatsApp/email) — event sudah tersimpan, tinggal hook.
10. **Tandai event delivered otomatis menutup order** (`payment_status` lunas hanya lewat payment gateway, bukan tracking).
11. **Retur (RMS)** — enum `returned` sudah ada, alur klaim garansi belum.

### P3 — Skala
12. **Webhook** provider menggantikan polling kalau volume naik.
13. **Multi-paket per order** — sekarang `hasOne`; kalau 1 order bisa dipecah jadi beberapa paket, ganti ke `hasMany`.
14. **RajaOngkir / tarif dinamis di checkout** — `CheckoutController::SHIPPING` masih hardcoded 5 kurir dengan harga flat; ini celah bisnis yang lebih besar daripada tracking.

---

## 5. Batasan yang perlu diketahui

1. **Halaman order tidak memanggil API tracking.** Status hanya berubah kalau ada `shipping:sync` (scheduler) atau input manual. Kalau `SHIPPING_TRACKING_SYNC=false`, tidak ada update otomatis.
2. **Provider manual = tidak ada riwayat otomatis.** Riwayat hanya dari `shipping:status`, tapi tombol "Lacak di situs kurir" tetap berfungsi.
3. **Jalur statis (`static/App.jsx`)** — frontend ini SPA statis (`@inertiajs/react` di-alias ke `resources/js/static/inertia.jsx`). Supaya data DB benar-benar tampil, dashboard order dan panel admin mengambil JSON dari endpoint Laravel (`GET /sketch/account/orders`, `GET /admin/orders`) saat user login; kalau 401/server mati, dashboard jatuh ke data localStorage.
4. **Order lama** dipetakan lewat `ProductionStage::fromLegacyOrderStatus()` dan bisa di-backfill dengan `php artisan shipping:backfill` (di produksi sudah termasuk di file SQL).
5. **`config/inertia.php` diubah** (menambah `page_paths` + `testing.page_paths`) karena `php artisan test` crash: `FileViewFinder` menerima `null`. Ini juga memperbaiki `assertInertia()` untuk test Inertia berikutnya.

---

## 6. Bukti verifikasi (agent, 15 Nov 2026)

| Pemeriksaan | Hasil |
| --- | --- |
| `php -l` semua file baru | bersih |
| `php artisan test` | **24 passed (160 assertions)**, termasuk 9 tracking + 7 admin/JSON |
| `php artisan list shipping` | 5 command terdaftar (assign/status/stage/sync/backfill) |
| `php artisan schedule:list` | `*/30 shipping:sync`, next due terhitung |
| `php artisan shipping:sync` | benar menolak saat sync disabled |
| `php artisan shipping:sync --force` | benar mendeteksi provider manual |
| `npm run build` | sukses (exit 0), termasuk halaman admin |
| `php artisan migrate --force` (pgsql lokal) | 6 migration DONE |
| `php artisan db:seed --force` | 2 produk + opsi kustomisasi |
| SQL produksi di MariaDB 10.4 | 2x jalan tanpa error, backfill benar, `is_admin` masuk, `migrations` tidak dobel |

**Belum diverifikasi** (butuh server manual oleh user): tampilan timeline di browser.

---

## 7. Aturan penting (jangan dilanggar)

- Jangan scraping situs kurir di production. Pakai provider API atau deep-link.
- Jangan panggil API tracking di dalam request halaman. Selalu lewat `shipping:sync` / queue.
- Jangan simpan status mentah kurir ke `order_shipments.status`. Selalu lewat `ShippingConfig::normalizeStatus()`.
- Jangan ubah `orders.status` langsung; pakai `ShipmentTracker::advanceProduction()` / `updateStatus()` agar timeline konsisten.
- Server dev hanya dijalankan manual oleh user (`npm run dev`, `npm run web`, `php artisan serve`).

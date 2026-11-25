# Rencana Tindak Lanjut — SHOESHOP.ID

Dokumen ini berisi daftar pekerjaan manual yang masih harus diselesaikan setelah implementasi kode.
Centang item satu per satu. Jangan menganggap selesai sebelum poin **Definisi Selesai** terpenuhi.

## Status Implementasi Saat Ini

Terakhir diperbarui: 20 November 2026.

Sudah selesai:

- Midtrans Snap: DP 50%, pelunasan, webhook signature, admin mark-paid.
- Dukungan **Signature Secret Key** Midtrans baru: `MIDTRANS_SIGNATURE_KEY`, bisa beberapa key dipisah koma, fallback ke Server Key untuk akun lama.
- **Mode demo presentasi**: gateway `demo`, halaman pembayaran palsu, dan tombol simulasi produksi hingga paket diterima. Lihat bagian 1.1.
- **Guard demo**: demo hanya aktif saat `PAYMENT_GATEWAY=demo`, `PAYMENT_DEMO_ENABLED=true`, dan bukan production.
- **Pelunasan dikunci** sampai tahap `siap dikirim`; tombol pelunasan baru muncul setelahnya.
- **Halaman legal**: Syarat & Ketentuan, Kebijakan Privasi, dan Garansi di `/sketch/terms`, `/sketch/privacy`, `/sketch/warranty` (konten draft, ganti kontak sebelum go-live).
- **Invoice**: `GET /orders/{order}/invoice` dengan tampilan siap cetak/PDF.
- **Profil pelanggan & buku alamat**: halaman `/sketch/account/profile` untuk ubah nama/telepon, ganti password, dan CRUD alamat (alamat utama dipakai untuk prefill checkout).
- **Verifikasi email opsional**: middleware `verified.shop` pada checkout/order/invoice, kirim ulang tautan, dan tanda tangan URL; default nonaktif lewat `SHOP_REQUIRE_EMAIL_VERIFICATION=false`.
- **Admin CRUD produk**: `/admin/products` untuk tambah, ubah, hapus, cari, dan atur harga/stok/berat produk.
- **Katalog single source**: `resources/data/catalog.json` menjadi sumber model, elemen, opsi kustom, ukuran, ekspedisi, dan highlight; dipakai backend (`SketchCatalog`) dan frontend statis.
- **Pembatalan pesanan**: customer hanya saat menunggu DP; admin bisa membatalkan; pembayaran pending otomatis kedaluwarsa.
- **Kuota**: maksimal pesanan aktif per user (`SHOP_MAX_ACTIVE_ORDERS`) dan kapasitas produksi harian (`SHOP_DAILY_PRODUCTION_CAPACITY`).
- **Command baru**: `php artisan assets:check` (cek 12 GLB wajib) dan `php artisan demo:reset` (bersihkan data demo, termasuk akun E2E dengan `--users`).
- **SEO**: `robots.txt`, `sitemap.xml`, meta Open Graph/Twitter, dan JSON-LD Organization.
- **CI**: GitHub Actions `.github/workflows/ci.yml` menjalankan seluruh test lalu build frontend.
- **E2E Playwright**: `npm run test:e2e` untuk storefront, akun/profil, prefill alamat, dan checkout demo.
- Auth: rate limit login/register/reset, halaman lupa & reset kata sandi, mode statis tidak bisa login palsu.
- Notifikasi: email antrean + WhatsApp Fonnte opsional.
- Ongkir: Biteship Rates + fallback tarif flat, validasi ulang harga di server.
- Newsletter: endpoint, honeypot, rate limit, export CSV admin.
- Admin: pencarian, filter tahap, pagination.
- Migrasi lokal sudah dijalankan dan `ProductSeeder` sudah di-seed.
- Verifikasi terakhir: `php artisan test` **89 passed (466 assertions)**, `npm run build` berhasil, `npm run test:e2e` **5/5 lulus**.
- E2E HTTP 27/27 dan reset password 9/9 (manual lama) tetap tercatat; data uji sudah dibersihkan dengan `demo:reset --force --users`.

Belum selesai / butuh aksi manual:

### P0 — Midtrans dan pembayaran nyata

Untuk demo client, bagian ini boleh ditunda dan gunakan **Mode demo presentasi** di bagian 1.1. Checklist berikut untuk go-live.

- [ ] User mendaftar akun Midtrans dan memilih environment **Sandbox**.
- [ ] Ambil **Merchant ID**, **Client Key**, **Server Key**, dan **Signature Secret Key** dari `Settings → Access Keys`.
- [ ] Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_MERCHANT_ID`, dan `MIDTRANS_SIGNATURE_KEY` di `.env`.
- [ ] Jalankan `php artisan config:clear`.
- [ ] Nyalakan server dan tunnel publik secara manual (`php artisan serve` + `ngrok http 8000`).
- [ ] Set **Payment Notification URL** Sandbox ke `https://xxxx.ngrok-free.app/payments/midtrans/notification`.
- [ ] Uji checkout sampai redirect ke Snap.
- [ ] Bayar DP Sandbox; pastikan webhook mengubah status `pending → dp_paid`, tahap `cutting`, dan email terkirim.
- [ ] Uji pelunasan sampai status `paid`.
- [ ] Kirim ulang webhook; pastikan pembayaran/email tidak dobel.
- [ ] Uji admin mark-paid manual.

### P1 — Integrasi eksternal

- [ ] Isi `BITESHIP_API_KEY`; uji tarif dinamis, ganti kode pos, dan fallback saat API gagal.
- [ ] Pastikan `products.weight_grams` semua produk sesuai; jangan biarkan produk utama memakai berat default.
- [ ] Isi SMTP produksi; uji email order dibuat, DP, pelunasan, update pengiriman, update tahap, dan reset password.
- [ ] Isi `FONNTE_TOKEN`; uji WhatsApp ke nomor sendiri. Kosongkan jika belum dipakai.
- [ ] Putuskan queue lokal: `sync` untuk uji cepat atau `database` + worker untuk mendekati produksi.
- [ ] Uji worker dan cek `failed_jobs`.

### P1 — Produksi

- [ ] Siapkan VPS/PaaS dengan PHP 8.2+, database, Nginx/Apache, HTTPS, dan permission `storage/` + `bootstrap/cache/`.
- [ ] Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, session/cookie production.
- [ ] Jalankan migrasi, build aset, dan cache config/route/view.
- [ ] Jalankan queue worker permanen via Supervisor/systemd.
- [ ] Aktifkan cron `schedule:run` jika tracking sync dipakai.
- [ ] Buat akun admin; hapus/revoke akun demo dengan password lemah.
- [ ] Siapkan backup database + `.env` dan monitoring error/uptime.
- [ ] Ganti ke key Midtrans Production, set `MIDTRANS_IS_PRODUCTION=true`, dan uji nominal kecil.

### P2 — Verifikasi akhir

- [ ] Uji manual browser desktop + mobile: home, shop, customizer, cart, checkout, dashboard order, admin.
- [ ] Uji lupa/reset password end-to-end dengan SMTP nyata.
- [ ] Uji static build Vercel hanya sebagai preview; pastikan tidak dipakai untuk auth/pembayaran.
- [ ] Perbarui dokumen ini dengan hasil uji akhir.
- [ ] Commit dan push setelah semua verifikasi selesai.

### P3 — Perbaikan kecil

- [x] Hilangkan implicit nullable `string $suffix = null` di `PaymentService::externalId()` agar aman PHP 8.4.
- [ ] Opsional: pertimbangkan logging response body Midtrans saat error agar troubleshooting lebih cepat.

## Hasil Uji Lokal Terakhir

Tanggal: 20 November 2026. Server dinyalakan manual oleh user; aset memakai hasil `npm run build`.

- [x] Unit/feature: `php artisan test` **89 passed (466 assertions)**.
- [x] Build produksi: `npm run build` berhasil (hanya peringatan ukuran chunk GLTF).
- [x] Playwright: `npm run test:e2e` **5/5 lulus** — storefront + SEO, legal pages, registrasi/ubah profil/alamat, prefill alamat di checkout, checkout demo sampai DP dibayar dan dashboard order.
- [x] E2E HTTP 27/27 skenario lulus: newsletter, register, cart, checkout, fallback ongkir, order, akses admin, mark DP, mark pelunasan, shipment, status resi, export CSV, logout, forgot password, login ulang.
- [x] E2E reset password 9/9 lulus: register, logout, kirim tautan, token dari mail log, reset, tolak password lama, terima password baru, login ulang.
- [x] Halaman publik merespons 200: home, shop, detail produk, custom, cart, login, register, forgot password.
- [x] Home ter-render penuh di Chrome headless; preloader selesai.
- [x] Tidak ada error baru di `storage/logs/laravel.log`.
- [x] Data user/order/newsletter hasil uji sudah dibersihkan (`php artisan demo:reset --force --users`).
- [ ] Pembayaran Midtrans nyata belum diuji karena kredensial belum diisi; checkout saat ini jatuh ke alur "tautan pembayaran belum tersedia".
- [ ] Ongkir masih memakai fallback flat karena `BITESHIP_API_KEY` belum diisi.
- [ ] Email masih mengikuti konfigurasi lokal; belum diuji ke SMTP nyata.

---

## 1. Environment Lokal

Salin / sesuaikan `.env`:

```env
APP_NAME=SHOESHOP.ID
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

SESSION_DRIVER=file
QUEUE_CONNECTION=database
CACHE_STORE=file
MAIL_MAILER=log
```

Catatan:

- `.env` lokal saat ini memakai `QUEUE_CONNECTION=sync`; email langsung diproses saat request.
- `QUEUE_CONNECTION=database` mewajibkan queue worker berjalan agar email terkirim.
- Gunakan `database` + worker sebelum uji produksi untuk memastikan antrean benar-benar berjalan.
- Jangan commit `.env`.

Setelah mengubah `.env`:

```bash
php artisan config:clear
```

### 1.1 Mode demo presentasi tanpa Midtrans

Untuk demo ke client tanpa akun Midtrans, gunakan gateway demo. Mode ini membuat halaman pembayaran palsu dan tombol simulasi progres produksi sampai paket diterima.

```env
PAYMENT_GATEWAY=demo
PAYMENT_DEMO_ENABLED=true
```

Lalu:

```bash
php artisan config:clear
```

Alur demo:

1. Client memilih produk, mengisi cart, dan checkout seperti biasa.
2. Checkout diarahkan ke halaman **Demo Pembayaran**, bukan Midtrans Snap.
3. Klik **Simulasikan pembayaran berhasil** untuk DP.
4. Buka **Dashboard Order**; status berubah menjadi `DP Dibayar`.
5. Klik **Simulasikan langkah berikutnya** untuk memperlihatkan tahap produksi.
6. Tahap berlanjut sampai **Siap kirim**, lalu sistem membuat resi demo JNE.
7. Klik tombol yang sama untuk status **Dijemput kurir**, **Dalam perjalanan**, **Sedang diantar**, dan **Diterima**.
8. Timeline order dan status pengiriman ikut berubah sampai selesai.

Peringatan:

- Mode demo hanya untuk presentasi. Jangan biarkan `PAYMENT_DEMO_ENABLED=true` di produksi.
- Setelah demo selesai, kembalikan:

```env
PAYMENT_GATEWAY=midtrans
PAYMENT_DEMO_ENABLED=false
```

- Jalankan `php artisan config:clear` lagi.
- Untuk demo client yang rawan, gunakan database atau environment terpisah agar order demo tidak bercampur dengan data asli.
- Email dan WhatsApp tetap mengikuti konfigurasi yang aktif; kosongkan kredensialnya jika tidak ingin notifikasi keluar saat demo.

### 1.2 E2E Playwright

Prasyarat: server manual hidup di `http://127.0.0.1:8000`, `PAYMENT_GATEWAY=demo`, `PAYMENT_DEMO_ENABLED=true`, dan aset sudah di-build.

```bash
npm run build
npm run test:e2e
```

- Override alamat server dengan `E2E_BASE_URL`.
- Test membuat user/order nyata di database lokal; bersihkan setelahnya:

```bash
php artisan demo:reset --force --users
```

- Laporan kegagalan ada di `test-results/` (screenshot + trace).

---

## 2. Midtrans

### 2.1 Daftar dan ambil kredensial sandbox

1. Buka `https://dashboard.midtrans.com`, pilih **Register**.
2. Daftar dengan email dan nomor HP aktif, lalu verifikasi email.
3. Setelah login, onboarding produksi boleh dilewati dulu untuk memakai Sandbox.
4. Pastikan environment di kiri atas adalah **Sandbox** (sidebar oranye).
5. Buka **Settings → Access Keys**.
6. Salin **Client Key** lewat ikon mata.
7. Klik **Generate server key**, beri nama misalnya `shoesshop-backend`.
   - Permission minimal: **Snap Checkout = Write**, **Core API = Read** (untuk cek status transaksi).
   - Server Key hanya ditampilkan sekali; segera simpan.
8. Salin **Signature Secret Key** lewat ikon mata. Sejak 28 Oktober 2026 key ini terpisah dari Server Key dan dipakai untuk verifikasi webhook.
9. Salin **Merchant ID** bila tersedia.

Isi `.env`:

```env
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxx
MIDTRANS_MERCHANT_ID=
MIDTRANS_SIGNATURE_KEY=xxxxxxxx
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_SNAP_BASE_URL=https://app.sandbox.midtrans.com/snap/v1
MIDTRANS_API_BASE_URL=https://api.sandbox.midtrans.com/v2
```

Catatan:

- `MIDTRANS_SERVER_KEY` hanya untuk request backend, jangan pernah ditaruh di frontend.
- `MIDTRANS_SIGNATURE_KEY` untuk verifikasi `signature_key` webhook. Bisa diisi beberapa key dipisah koma saat rotasi.
- Akun Midtrans lama boleh mengosongkan `MIDTRANS_SIGNATURE_KEY`; kode akan fallback ke Server Key.
- Jangan memakai key Production di environment Sandbox atau sebaliknya.

### 2.2 Set URL notifikasi

Di dashboard Midtrans, isi Payment Notification URL:

```text
https://domain-kamu/payments/midtrans/notification
```

Untuk lokal, gunakan tunnel publik (ngrok/cloudflared) karena Midtrans tidak bisa mengakses `localhost`:

```bash
ngrok http 8000
```

Lalu set:

```text
https://xxxx.ngrok-free.app/payments/midtrans/notification
```

### 2.3 Uji pembayaran

- [ ] Checkout membuat order dan redirect ke halaman Snap.
- [ ] Bayar DP dengan QRIS/VA sandbox.
- [ ] Webhook masuk; status order berubah `pending` → `dp_paid`.
- [ ] Tahap produksi otomatis menjadi `cutting`, status order `production`.
- [ ] Email "DP diterima" terkirim.
- [ ] Tombol pelunasan muncul di Dashboard Order.
- [ ] Bayar pelunasan; status menjadi `paid`.
- [ ] Email "Pesanan sudah lunas" terkirim.
- [ ] Webhook dikirim ulang tidak menggandakan pembayaran/email.

### 2.4 Sebelum produksi

- [ ] Ganti ke production key.
- [ ] Set `MIDTRANS_IS_PRODUCTION=true`.
- [ ] Set base URL production:
  - `MIDTRANS_SNAP_BASE_URL=https://app.midtrans.com/snap/v1`
  - `MIDTRANS_API_BASE_URL=https://api.midtrans.com/v2`
- [ ] Pastikan webhook HTTPS dan dapat diakses publik.
- [ ] Uji nominal kecil dengan metode pembayaran nyata.
- [ ] Pastikan `enabled_payments` di `config/payment.php` sesuai kesepakatan merchant.

---

## 3. Biteship Rates

### 3.1 Isi konfigurasi asal pengiriman

```env
BITESHIP_API_KEY=xxxxxxxx
SHIPPING_ORIGIN_POSTAL_CODE=16411
SHIPPING_ORIGIN_CITY=Depok
SHIPPING_ORIGIN_ADDRESS="Workshop SHOESHOP.ID, Depok"
SHIPPING_ORIGIN_NAME="SHOESHOP.ID"
SHIPPING_ORIGIN_PHONE=081200000000
SHIPPING_DEFAULT_WEIGHT_GRAMS=1200
SHIPPING_RATE_CACHE_MINUTES=15
```

### 3.2 Pastikan berat produk benar

- [ ] Cek kolom `products.weight_grams` untuk semua produk.
- [ ] Produk custom yang lebih berat (boots, add-on sol) sesuaikan beratnya.
- [ ] Berat default hanya fallback; jangan biarkan produk utama memakai default jika tidak sesuai.

### 3.3 Uji ongkir

- [ ] Isi kode pos valid di checkout; daftar kurir berubah sesuai Biteship.
- [ ] Ganti kode pos; tarif berubah.
- [ ] Kode pos tidak valid / API gagal; fallback tarif flat muncul.
- [ ] Pilih tarif dinamis, submit checkout; harga di order sama dengan tarif server.
- [ ] Ubah harga lewat devtools; server menolak/mengabaikan harga palsu.
- [ ] Cek cache 15 menit; pastikan tarif tidak berubah-ubah sendiri.

Catatan: `BITESHIP_API_KEY` yang sama dipakai untuk rates dan tracking. Tracking otomatis hanya aktif jika `SHIPPING_TRACKING_PROVIDER=biteship` dan `SHIPPING_TRACKING_SYNC=true`.

---

## 4. Notifikasi Email & WhatsApp

### 4.1 Email

Untuk lokal, `MAIL_MAILER=log` cukup; cek isi email di:

```text
storage/logs/laravel.log
```

Untuk produksi, isi SMTP:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.domain-kamu
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="hello@shoesshop.id"
MAIL_FROM_NAME="SHOESHOP.ID"
```

Uji:

- [ ] Email order dibuat terkirim.
- [ ] Email DP diterima terkirim.
- [ ] Email pelunasan terkirim.
- [ ] Email update pengiriman terkirim.
- [ ] Email update tahap produksi terkirim.
- [ ] Email reset kata sandi terkirim.

### 4.2 WhatsApp (opsional)

```env
FONNTE_TOKEN=xxxxxxxx
FONNTE_URL=https://api.fonnte.com/send
```

- [ ] Nomor customer memakai format yang bisa dinormalisasi (`08...` atau `62...`).
- [ ] Uji kirim ke nomor sendiri.
- [ ] Jika tidak ingin WA, kosongkan `FONNTE_TOKEN`; notifikasi WA otomatis dilewati.

---

## 5. Queue Worker

Aktifkan:

```env
QUEUE_CONNECTION=database
```

Jalankan worker di terminal terpisah:

```bash
php artisan queue:work --tries=3 --timeout=120
```

Mode development yang auto-reload kode:

```bash
php artisan queue:listen --tries=3 --timeout=120
```

Perintah penting:

```bash
php artisan queue:restart
php artisan queue:failed
php artisan queue:retry all
php artisan queue:flush
```

Checklist:

- [ ] Worker berjalan saat email diuji.
- [ ] Tabel `jobs` terisi lalu kosong setelah worker memproses.
- [ ] Tabel `failed_jobs` dicek setelah testing.
- [ ] Worker di-restart setiap deploy.
- [ ] Di produksi worker dijalankan lewat Supervisor/systemd.

Contoh Supervisor (Linux):

```ini
[program:shoesshop-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/shoesshop/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/shoesshop/storage/logs/worker.log
stopwaitsecs=3600
```

---

## 6. Session, Cookie, dan Keamanan

Produksi:

```env
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
SESSION_DOMAIN=domain-kamu
```

Checklist:

- [ ] `APP_DEBUG=false` di produksi.
- [ ] HTTPS aktif.
- [ ] `APP_URL` sesuai domain.
- [ ] Migrasi `sessions` sudah jalan.
- [ ] Rate limit login (5/menit) dan newsletter (3/menit) diuji.
- [ ] Akun admin dibuat dengan `php artisan admin:make email@domain.com`.
- [ ] Tidak ada akun demo/admin default dengan password lemah.
- [ ] Foto kaki tetap privat; hanya admin yang bisa akses.
- [ ] Backup database dan `.env` aman.

---

## 7. Admin & Data

- [ ] Login sebagai admin.
- [ ] Cek daftar order, pencarian invoice/nama/resi, filter tahap, pagination.
- [ ] Update tahap produksi.
- [ ] Input kurir + resi.
- [ ] Update status pengiriman.
- [ ] Tandai DP lunas manual.
- [ ] Tandai pelunasan lunas manual.
- [ ] Export newsletter CSV.
- [ ] Pastikan data lama: jalankan `php artisan shipping:backfill --dry-run`, lalu tanpa `--dry-run` jika perlu.

Perintah admin:

```bash
php artisan admin:make email@domain.com
php artisan admin:make email@domain.com --revoke
```

---

## 8. Checklist Testing Manual di Browser

Jalankan server secara manual terlebih dahulu (agent tidak menjalankan server):

```bash
php artisan serve
npm run dev
```

Atau production build:

```bash
npm run build
php artisan serve
```

Uji:

- [ ] Home, shop, detail produk, customizer, cart.
- [ ] Guest checkout diarahkan ke login.
- [ ] Register akun baru.
- [ ] Lupa kata sandi → email reset → reset berhasil.
- [ ] Login → checkout → DP → Snap.
- [ ] Dashboard order menampilkan status, timeline, pengiriman, tombol bayar.
- [ ] Admin panel bisa mengelola order.
- [ ] Newsletter footer menyimpan email; email duplikat tidak menggandakan.
- [ ] Export newsletter CSV terbuka di Excel.
- [ ] Ongkir dinamis dan fallback.
- [ ] Mobile view checkout/order dashboard.
- [ ] Static build (Vercel) hanya untuk preview; login/pembayaran tidak berfungsi tanpa Laravel.

---

## 9. Deployment Produksi

### 9.1 Server

- [ ] VPS/Node dengan PHP 8.2+, Composer, Node, MySQL/PostgreSQL.
- [ ] Docroot Nginx ke folder `public/`.
- [ ] PHP-FPM aktif.
- [ ] HTTPS (Let's Encrypt).
- [ ] Permission `storage/` dan `bootstrap/cache/` dapat ditulis.

### 9.2 Deploy

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Sebelum deploy, jalankan:

```bash
php artisan assets:check
```

`assets:check` memastikan semua GLB wajib ada. Catatan aset:

- GLB customizer di `public/3d-assets/*.glb` berukuran ~60–90 MB dan **tidak** masuk git; salin manual ke server (rsync/S3) dengan path yang sama.
- GLB produk di `public/assets/images/products/**/*.glb` berukuran kecil (0,2–5,5 MB). Saat ini masih untracked; jalankan `git add` sebelum commit agar ikut terdeploy.
- `composer.lock` dan `package-lock.json` sekarang **tidak** di-`gitignore`; commit keduanya agar dependency reproducible.

Jika ada perubahan aset publik:

```bash
php artisan storage:link
```

### 9.3 Cron & Worker

Cron scheduler:

```cron
* * * * * cd /var/www/shoesshop && php artisan schedule:run >> /dev/null 2>&1
```

- [ ] Cron aktif jika tracking sync dipakai.
- [ ] Supervisor queue worker aktif.
- [ ] Log worker dan Laravel dipantau.
- [ ] Backup harian database.
- [ ] Monitoring uptime dan error.

### 9.4 Vercel

- [ ] Pahami bahwa `vercel.json` saat ini hanya untuk SPA statis.
- [ ] Jangan gunakan Vercel static untuk produksi pembayaran/auth.
- [ ] Produksi harus dilayani Laravel (VPS/PaaS dengan PHP).
- [ ] Jika tetap memakai Vercel untuk frontend, arahkan API ke backend Laravel dan sesuaikan CORS/session/cookie.

---

## 10. Troubleshooting Cepat

| Gejala | Cek |
| --- | --- |
| Checkout tidak redirect ke Snap | `MIDTRANS_SERVER_KEY`, log Laravel, koneksi keluar server |
| Webhook tidak mengubah status | URL notification, `MIDTRANS_SIGNATURE_KEY`, signature, `gross_amount`, log |
| Email tidak terkirim | `QUEUE_CONNECTION`, worker, `failed_jobs`, konfigurasi SMTP |
| Ongkir selalu flat | `BITESHIP_API_KEY`, origin postal, log Biteship, cache |
| Login selalu gagal | rate limit, email/password, session driver, cookie domain |
| Reset password tidak masuk | mail config, worker, spam folder, token kedaluwarsa |
| Admin 403 | `php artisan admin:make email@domain.com` |
| Aset 404 setelah deploy | `npm run build`, permission `public/build`, cache browser |
| Foto kaki 404 | file di `storage/app/private` atau `storage/app/public`, cek disk |

---

## 11. Definisi Selesai

Proyek dianggap selesai untuk diluncurkan jika:

- [ ] Semua kredensial produksi terisi dan diuji.
- [ ] Pembayaran DP + pelunasan nyata berhasil.
- [ ] Webhook Midtrans terverifikasi di server produksi.
- [ ] Ongkir dinamis dan fallback berjalan.
- [ ] Email dan WhatsApp terkirim.
- [ ] Queue worker + cron berjalan permanen.
- [ ] Admin bisa mengelola order dan export newsletter.
- [ ] Uji manual desktop + mobile lolos.
- [ ] Backup dan monitoring aktif.
- [ ] Tidak ada secret di repository.

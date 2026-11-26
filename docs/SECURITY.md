# Keamanan — Hasil Audit & Perbaikan

Dokumen ini merangkum audit keamanan menyeluruh (flow auth → cart → checkout →
pembayaran → produksi → pengiriman → admin) beserta perbaikannya.

Terakhir diperbarui: 26 November 2026

---

## 1. P0 — Kritis (sudah diperbaiki)

### 1.1 Path traversal di `server.php`
Router `php -S` dulu melakukan `file_exists(__DIR__.'/public'.$uri)` tanpa
normalisasi, sehingga URL seperti `/%2e%2e%2f.env` membaca file di luar `public/`
(`.env`, `.git/config`, foto kaki privat, bahkan source PHP).

**Perbaikan:** `bootstrap/public-file-resolver.php`
- `realpath()` pada path, wajib berada di dalam `public/`.
- Tolak ekstensi source PHP (`php`, `phtml`, `phar`, …) dan file tersembunyi (`.env`, `.htaccess`).
- Diuji otomatis di `tests/Unit/PublicFileResolverTest.php` (10 varian traversal).

### 1.2 Tidak ada security header
**Perbaikan:** `app/Http/Middleware/SecurityHeaders.php`
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN` + CSP `frame-ancestors 'self'` (anti clickjacking)
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy` (camera/mic/geolocation mati)
- `Strict-Transport-Security` saat HTTPS
- CSP penuh hanya aktif di production (`SECURITY_CSP_ENABLED`).

### 1.3 Trusted proxies & cookie sesi
Di belakang tunnel/proxy, `$request->ip()` berisi IP proxy sehingga rate limit
per-IP menjadi kuota global (satu penyerang bisa memblokir semua pengunjung).

**Perbaikan:**
- `bootstrap/app.php` memanggil `trustProxies()` (default `127.0.0.1`, `::1`; atur `TRUSTED_PROXIES`).
- `config/security.php`: `FORCE_HTTPS` (default aktif di production) →
  `URL::forceScheme('https')` + `session.secure = true`.
- `APP_DEBUG` dipaksa `false` di production walau `.env` salah.

---

## 2. P1 — Serius (sudah diperbaiki)

| Masalah | Perbaikan |
| --- | --- |
| Rate limit bolong di `PATCH/DELETE /cart`, cek ongkir, pembayaran, demo | limiter baru: `cart`, `shipping-rates`, `checkout`, `payments`, `demo` |
| CSV injection di export newsletter (`=1+1@…`) | `Admin\NewsletterController::safeCsv()` memberi prefix `'` |
| Email enumeration di `/register` | respons identik + tidak auto-login (redirect ke `/login`) |
| Email jadi case-sensitive setelah edit profil | `ProfileController::update()` men-`Str::lower()` email |
| Order batal bisa "hidup lagi" lewat ubah tahap/status pengiriman | guard `cancelled` di `ShipmentTracker` + admin controller + demo |
| Pembayaran manual bisa menandai lunas order yang sudah batal | cek ulang `ensureNotCancelled` di dalam transaksi |
| WhatsApp bisa dipakai spam nomor orang lain | 1 pesan/order/menit + batas `FONNTE_MAX_PER_DAY` per nomor |

---

## 3. P2 — Flow rusak (sudah diperbaiki)

| Masalah | Perbaikan |
| --- | --- |
| Upload foto kaki selalu terkunci (props auth kosong di SPA) | `StaticRouter` mengisi `props.auth.user` dari `/auth/user`; `Sizing` punya fallback fetch |
| `/products/{slug}` tidak pernah menampilkan configurator 3D | `App.jsx` merutekan ke `Product/Show` dengan props dari `getConfiguratorData()` |
| Fallback produk tanpa `sizes` bikin `ProductDetail` crash | default `sizes`, `lead_time`, `gallery`, `price`, `desc` |
| `public/storage` bukan symlink (file teks ter-commit) | dihapus dari git + `.gitignore`; jalankan `php artisan storage:link` di server |
| Tidak ada `public/.htaccess` (Apache/InfinityFree 404) | ditambahkan (front controller + tolak file tersembunyi) |
| Build menyalin aset internal (`evid` 76MB `.blend`, `.py`, `.glb` 65MB) | filter `vite.config.js` mengecualikan `3d-models`, `evid`, `pemanis` |
| Sampah repo: `*.pid`, `%TEMP%mam-install.cmd`, `docs/playit.txt` | dihapus dari git + `.gitignore` |
| Meta description mojibake (`ShoeShop ??`) | diperbaiki di `app.blade.php` |

---

## 4. Perintah verifikasi

```bash
php artisan test                 # 106 test
php artisan security:check       # laporan postur keamanan sebelum deploy
php artisan assets:check         # aset 3D wajib
npm run build
```

Exploit yang dulu berhasil (sekarang harus gagal):

```
GET /%2e%2e%2f.env
GET /..%2f.env
GET /%2e%2e%2fstorage%2fapp%2fprivate%2ffoot-measurements%2fkaki.jpg
GET /%2e%2e%2f.git%2fconfig
GET /index.php
```

---

## 5. Checklist go-live

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_URL=https://…`, `FORCE_HTTPS=true`, `SESSION_SECURE_COOKIE=true`
- [ ] `PAYMENT_GATEWAY=midtrans`, `PAYMENT_DEMO_ENABLED=false`
- [ ] `MIDTRANS_SERVER_KEY` + `MIDTRANS_SIGNATURE_KEY` terisi
- [ ] `MAIL_MAILER` bukan `log`
- [ ] `TRUSTED_PROXIES` diisi bila di belakang proxy/tunnel
- [ ] `php artisan storage:link`
- [ ] `php artisan security:check` tanpa status BAHAYA

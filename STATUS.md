# STATUS PROYEK — SHOESHOP.ID

Terakhir diperbarui: 26 November 2026
Status: **security pass selesai** — audit seluruh flow + perbaikan P0/P1/P2

---

## 0. Security pass (26 November 2026)

Audit menyeluruh flow auth → cart → checkout → pembayaran → produksi →
pengiriman → admin. Semua temuan sudah diperbaiki dan diverifikasi.

### P0
- **Path traversal di `server.php`** — `/%2e%2e%2f.env`, `..%2fstorage/...`,
  `.git/config`, dan source PHP bisa dibaca publik. Sekarang path di-resolve
  lewat `bootstrap/public-file-resolver.php` (realpath + wajib di dalam
  `public/`, tolak PHP/hidden file). Regresi: `tests/Unit/PublicFileResolverTest.php`.
- **Security headers** — middleware baru `SecurityHeaders`: nosniff,
  X-Frame-Options, CSP (production), Referrer-Policy, Permissions-Policy, HSTS.
- **Trusted proxies + HTTPS** — `bootstrap/app.php` mengatur `trustProxies`;
  `config/security.php` menyalakan `FORCE_HTTPS` di production (cookie sesi
  Secure). `APP_DEBUG` dipaksa `false` di production.

### P1
- Rate limit baru: `cart` (PATCH/DELETE), `shipping-rates`, `checkout`,
  `payments`, `demo`.
- CSV injection di export newsletter dinetralkan.
- Registrasi tidak membocorkan email terdaftar dan tidak auto-login.
- Email profil di-lowercase (login konsisten di Postgres).
- Order `cancelled` tidak bisa dihidupkan lagi lewat tahap/status/demo.
- Pembayaran manual cek ulang status batal di dalam transaksi.
- WhatsApp: 1 pesan/order/menit + batas `FONNTE_MAX_PER_DAY` per nomor.

### P2
- Upload foto kaki berfungsi lagi (`usePage` mengisi props auth + fallback `/auth/user`).
- `/products/{slug}` membuka configurator 3D di SPA statis.
- `ProductDetail` aman tanpa `sizes`/`gallery` (tidak crash).
- `public/storage` (file teks) dihapus dari git → `php artisan storage:link` bisa jalan.
- `public/.htaccess` ditambahkan.
- Build tidak lagi menyalin `assets/evid` dan `assets/pemanis`.
- Sampah repo dihapus (`*.pid`, `%TEMP%mam-install.cmd`, `docs/playit.txt`).
- Mojibake meta description diperbaiki.
- Command baru: `php artisan security:check` (cek postur sebelum deploy).

---

## 1. Sudah sampai mana

Homepage (`/sketch/home`) sudah dirapikan (clean editorial pass), hero 3D memakai model leather boot, seluruh halaman sudah route-level lazy loading, dan 3D/GSAP sekarang hanya dimuat saat benar-benar dibutuhkan. Base Vite sudah kondisional (`/build/` hanya saat build, `/` saat dev). Build produksi sukses dan semua route sudah dicek tanpa 404 / page error / overflow horizontal.

Terbaru (batch ini):
- **Preloader sepatu berputar** saat refresh / masuk pertama — markup+CSS inline di `index.html` dan `app.blade.php`, logika progres di `resources/js/lib/preloader.js` (menunggu chunk halaman, window `load`, webfont, gambar above-the-fold, dan model 3D hero di desktop; dengan timeout anti macet).
- **Inner pages diseragamkan ke homepage** — palet `:root` storefront di-update ke palet bersih home (`#f3eee1` dkk), header/footer/hero/punya/panel memakai token yang sama, hero light editorial (bukan dark parallax), parallax di halaman non-home dinonaktifkan (`ParallaxImage`/`Hero` jadi statis).

Perubahan terakhir sudah dipecah ke beberapa commit; yang tersisa adalah verifikasi manual dev server + push.

---

## 2. Yang sudah diubah

### Hero 3D
- `HomeShoeScene.jsx`: model `leather-boot-home.glb`, `BASE_ROTATION_Y = -0.7`, `MODEL_SCALE = 1.3`, `HOME_POSITION_X = 0.78`.
- Animasi scroll: travel kanan → tengah → kiri (`travelX = HOME_POSITION_X - eased * 1.9`) + arc Y + rotasi `2.3π`; kamera disesuaikan.
- `Home.jsx`: `<HeroJourney boot={boot}>`, `heroShoe` dihapus, fallback foto ke `/assets/images/opt/boots/front-side.webp`.

### Clean design pass homepage (`home.css`)
- Palet baru: `--paper #f3eee1`, `--ivory #fbf8f0`, `--stone #e9e3d5`, `--ink #2e2f24`, `--body #3a302a`, `--leather #5b4744`, `--brass #e3b552`, `--moss #64634f`, `--line rgba(46,47,36,.13)`, `--espresso #3a2d27`.
- Grain SVG fixed (opacity `.045`), heading/ghost text diperkecil, rail `230vh`, galeri `9 → 7`, newsletter jadi blok terang, kontras teks dinaikkan.

### Perbaikan mobile
- `.shoe-landing .shoe-journey__photo .shoe-media { width:100%; height:100%; }` (foto fallback hero tidak lagi gepeng/kosong).
- GSAP/parallax hanya jalan di desktop; mobile tidak mengunduh GSAP.

### Optimasi aset gambar
- `catalog.js` + `routes/sketch.php`: produk pakai WebP di `/assets/images/opt/...` (galeri 5 gambar per produk).
- `public/assets/images/opt/` (untracked) berisi hasil konversi.

### Lazy loading (pekerjaan terakhir)
- `resources/js/static/App.jsx`: semua page pakai `React.lazy()` + `<Suspense fallback={<PageLoader />}>`.
- `resources/css/app.css`: style `.hm-page-loader` + keyframes.
- `resources/js/lib/usePageParallax.js` (baru): GSAP di-`import()` dinamis, dibungkus cek `matchMedia` desktop agar mobile tidak memuat GSAP sama sekali.
- `Home.jsx`: gambar below-fold kembali `loading="lazy"`.
- `vite.config.js`:
  - `base: '/build/'` → memperbaiki 404 dynamic chunk (`/assets/...` → `/build/assets/...`).
  - `manualChunks: { three: [...] }` **dihapus** → three tidak lagi bocor ke semua halaman.

### Perbaikan base Vite (P0 selesai)
- `vite.config.js`: `base: command === 'build' ? '/build/' : '/'` → dev server kembali di `/`, build tetap di `/build/`.
- Diverifikasi via `resolveConfig`: serve `/`, build `/build/`; `npm run build` sukses dengan hash chunk identik.

### Dokumentasi
- `AGENTS.md` (baru): aturan server manual + kewajiban cek skill di `.agents/skills/` sebelum task design/visual/frontend.
- `package.json`: tambah dependency `gsap ^3.15.1` (catatan: `package-lock.json` di-`gitignore`).

---

## 3. File yang berubah

| File | Status | Keterangan |
|---|---|---|
| `package.json` | M | + `gsap` |
| `resources/css/app.css` | M | +29 baris loader |
| `resources/css/home.css` | M | +1037 baris clean pass |
| `resources/js/Components/Parallax/index.jsx` | M | tuning parallax/reveal |
| `resources/js/Components/Sketch/HomeShoeScene.jsx` | M | model + animasi hero |
| `resources/js/Pages/Sketch/Home.jsx` | M | hero, lazy image, galeri 7 |
| `resources/js/static/App.jsx` | M | lazy routes + Suspense |
| `resources/js/static/catalog.js` | M | gambar WebP |
| `routes/sketch.php` | M | gambar WebP |
| `vite.config.js` | M | base kondisional + hapus `manualChunks` |
| `vite.config.js` | M | base kondisional + hapus `manualChunks` |
| `AGENTS.md` | A | aturan agent (baru) |
| `STATUS.md` | A | dokumen status ini (baru) |
| `resources/js/lib/usePageParallax.js` | A | GSAP lazy + gate desktop (baru) |
| `public/assets/images/opt/` | A | gambar WebP produk (baru) |
| `public/assets/3d-models/chelsea-boot-home.glb` | A | model Chelsea teroptimasi — **disimpan** untuk kebutuhan customizer |
| `public/build/**` | ignored | hasil build (tidak masuk git) |

---

## 4. Bukti verifikasi

`npm run build` sukses. Ukuran final (gzip):

| Chunk | Size | Gzip | Kapan dimuat |
|---|---|---|---|
| `app-*.js` | 156.24 kB | 50.91 kB | semua halaman (react, dsb.) |
| `Home-*.js` | 28.91 kB | 8.38 kB | hanya Home |
| `Gltf-*.js` | 890.53 kB | 240.99 kB | **hanya** saat 3D aktif |
| `Shoe3DStage-*.js` | 180.96 kB | 61.87 kB | hanya Customizer/Preview |
| `HomeShoeScene-*.js` | 3.87 kB | 1.95 kB | hanya Home desktop |
| `index-*.js` (gsap) | 71.26 kB | 28.10 kB | hanya Home desktop |
| `ScrollTrigger-*.js` | 44.09 kB | 18.29 kB | hanya Home desktop |
| page chunks lain | 2–10 kB | — | per halaman |

Hasil probe route (Playwright headless):

| Route | Chunk berat | 3D | Status |
|---|---|---|---|
| `/sketch/home` (desktop) | Home + HomeShoeScene + Gltf + ScrollTrigger | ya | OK, no 404 |
| `/sketch/home` (mobile) | — | tidak | OK, foto fallback termuat |
| `/sketch/shop` | — | tidak | OK |
| `/sketch/our-story` | — | tidak | OK |
| `/login`, `/register` | — | tidak | OK |
| `/sketch/sizing`, `/cart`, `/checkout`, `/account/orders` | — | tidak | OK |
| `/sketch/shop/boots` | — | tidak | OK |
| `/sketch/custom` | — | tidak | OK |
| `/sketch/custom/boots`, `/sketch/custom/boots/preview` | Shoe3DStage + Gltf | ya | OK |

Semua route: tidak ada `pageerror`, tidak ada response ≥400, tidak ada overflow horizontal.

Verifikasi dev server (Chrome headless + CDP, `http://localhost:5173`):

| Route | Viewport | Hasil |
|---|---|---|
| `/sketch/home` | desktop 1440 | 3D canvas aktif, GSAP + HomeShoeScene termuat, 0 error |
| `/sketch/home` | mobile 390 | tanpa canvas/GSAP/three, foto fallback termuat, 0 error |
| `/sketch/shop`, `/sketch/custom`, `/sketch/our-story` | desktop | 0 error, tanpa 3D |
| `/sketch/custom/boots` | desktop | canvas 3D aktif, 0 error |

Semua request 200 (tidak ada 404 chunk), `scrollOverflowX = 0`, tidak ada gambar rusak. Satu warning React `fetchPriority` ditemukan lalu diperbaiki (pakai atribut lowercase `fetchpriority`).

---

## 5. Yang perlu dilanjutkan (prioritas)

1. **P0 — Verifikasi dev server (butuh user).** Base sudah kondisional, tapi `npm run dev` belum dijalankan agent. User jalankan manual lalu tes `/sketch/home`, `/sketch/shop`, dan `/sketch/custom` (cek tidak ada 404 chunk/hot file).
2. **P1 — Push.** Commit lokal sudah rapi per kelompok; belum di-push ke `origin/main`.
3. **P1 — Model hero.** Hero memakai `leather-boot-home.glb`; `chelsea-boot-home.glb` **disimpan** (dipakai untuk kebutuhan customizer) dan sudah di-commit.
4. **P2 — Rapikan sisa aset.** JPEG lama **jangan dihapus** dulu: masih dipakai di `OurStory`, `OrderDashboard`, `Login`, `Register`, fallback `Shop`/`ChooseModel`, dan `Pages/Product/*`.
5. **P2 — Dependency deployment.** `public/3d-assets/*.glb` di-`gitignore`; GLB customizer harus tersedia manual di server. `package-lock.json` juga di-`gitignore` — dependency tidak terkunci saat deploy.
6. **P2 — Uji perangkat nyata.** Cek Home desktop (animasi 3D + scroll) dan mobile (fallback) di browser asli; uji juga reduced-motion.
7. **P3 — Warning chunk.** `Gltf` 890 kB masih > 500 kB, tapi lazy (hanya 3D) sehingga bisa diterima. Opsional: turunkan lewat kompresi GLB atau `chunkSizeWarningLimit`.
8. **P3 — Audit lanjutan.** Sesuai `AGENTS.md`, load skill `web-design-guidelines` / `review-animations` sebelum audit UI/motion berikutnya.

---

## 6. Aturan penting (jangan dilanggar)

- Server dev **hanya** dijalankan manual oleh user: `npm run dev`, `npm run web`, `php artisan serve`. Agent tidak boleh menyalakan/mematikan.
- Task design/visual/frontend: cek `.agents/skills/` dulu dan load skill relevan.
- Build: `npm run build` → output `public/build/` (di-`gitignore`).
- Jangan commit tanpa instruksi eksplisit.

# AGENTS.md

## Peta Kode: `GOD_FILE.md` (WAJIB — Baca Sebelum Revisi/Build)

`GOD_FILE.md` (di root project) adalah **peta komentar seluruh kode first-party** (188 file, 7 area). Isinya: per file ada **RINGKASAN** (file itu isinya apa) + daftar **KOMENTAR** (nama fungsi/method/komponen/seksi + tujuannya).

**Sebelum me-revisi atau membangun sesuatu, agent WAJIB membaca `GOD_FILE.md` terlebih dahulu** untuk mengetahui file apa yang benar-benar perlu disentuh.

### Aturan

1. **Cari dulu di `GOD_FILE.md`.** Cari fitur/file yang diminta user, baca `RINGKASAN`-nya, lalu tentukan file target yang tepat.
2. **Tetap di dalam scope.** Hanya edit file yang relevan dengan task. Jangan menyentuh file lain hanya karena letaknya berdekatan atau mirip namanya.
3. **Jangan cross-over antar area.** Fitur backend jangan sampai mengubah file frontend (dan sebaliknya) kecuali memang diperlukan dan dijelaskan alasannya. Batas antar modul:
   - Backend: `app/` (Http, Models, Services, Payments, Shipping, dsb), `routes/`, `config/`, `database/`.
   - Frontend: `resources/js/` (Pages, Components, lib, static), `resources/css/`.
   - Presentasi/template: `resources/views/` (Blade).
   - Test: `tests/` (PHPUnit & E2E Playwright).
4. **Kerjakan per-bagian.** Selesaikan satu file/area dulu, baru lanjut. Jangan edit banyak file lintas-area sekaligus tanpa perencanaan.
5. **Setelah selesai, verifikasi.** Backend PHP: `php -l <file>`. Frontend/JS: `npm run build`. Pastikan tidak merusak sintaks.

Tujuan aturan ini: agar revisi/build **tidak salah sasaran** dan **tidak menyentuh file yang tidak perlu**, sehingga perubahan tetap terkontrol.

## Development Server (WAJIB — Manual)

Server development hanya boleh dihidupkan **secara manual oleh user**. Agent dilarang keras menjalankan atau mematikan server berikut:

- `npm run dev`
- `npm run web`
- `php artisan serve`

### Aturan

1. Agent TIDAK BOLEH menjalankan perintah di atas, baik langsung maupun sebagai bagian dari testing.
2. Jika testing membutuhkan server hidup, agent WAJIB memastikan server sudah dihidupkan manual oleh user terlebih dahulu.
3. Jika server belum dihidupkan manual oleh user, agent TIDAK BOLEH menjalankan testing yang memerlukan server, dan harus menghentikan testing serta memberi tahu user untuk menghidupkan server secara manual.
4. Agent boleh menjalankan perintah selain server (misal build, lint, unit test yang tidak butuh server) tanpa harus menunggu server hidup.

### Pesan jika server belum hidup

Jika testing membutuhkan server tetapi belum ada server yang dihidupkan manual, agent wajib menghentikan testing dan memberi tahu user:

> Server belum dihidupkan. Silakan jalankan `npm run dev` / `npm run web` / `php artisan serve` secara manual terlebih dahulu, lalu beri tahu saya untuk melanjutkan testing.

## Design, Visual & Frontend (WAJIB — Cek Skill Dulu)

Sebelum mengerjakan task yang menyentuh design, visual, UI/UX, atau frontend (CSS, layout, komponen, animasi, copy visual, review tampilan), agent WAJIB mengecek skill yang tersedia di `.agents/skills/` dan memuat yang relevan dengan tool `skill` terlebih dahulu. Jangan langsung menulis atau mengubah kode tampilan sebelum mengecek skill.

Skill yang paling sering relevan:

- `landing-page-design` — struktur halaman, layout, copy, tipografi, spacing, warna, ikon, motion.
- `frontend-dev` — membangun halaman/fitur frontend lengkap dengan visual, motion, dan media.
- `better-design` — membuat, memperbaiki, atau mereview UI/UX.
- `emil-design-eng` — polish komponen dan keputusan detail visual/animasi.
- `web-design-guidelines` — audit aksesibilitas, UX, dan praktik UI.
- `animate`, `animate-text`, `choreograph`, `gestures`, `animation-performance` — implementasi dan tuning animasi/interaksi.
- `review-animations`, `improve-animations`, `find-animation-opportunities`, `remove-animations` — review, audit, dan perbaikan motion.
- `pick-ui-library`, `prototype`, `superdesign`, `figma-designer`, `shader-dev`, `break-ui`, `apple-design`, `animation-vocabulary` — sesuai kebutuhan task.

Jika ragu skill mana yang dipakai, cek daftar skill terlebih dahulu, baru mulai implementasi.

## Aset 3D Produk (.glb)

Setiap model 3D sepatu tersedia di `public/assets/images/products/<folder>/`. Jika user membutuhkan file 3D produk, gunakan path berikut tanpa perlu konfirmasi manual:

| Produk | Path file .glb |
| --- | --- |
| Chelsea Boots | `public/assets/images/products/chelsea-boots/chelsea boot.glb` |
| Derby | `public/assets/images/products/derby/derby.glb` |
| Docmart | `public/assets/images/products/docmart/dockmart.glb` |
| Loafers | `public/assets/images/products/loafers/loafer.glb` |
| Low Derby | `public/assets/images/products/low derby/low derby.glb` |
| Moc Toe | `public/assets/images/products/moc toe/moctoe.glb` |
| Moc Toe Oxford | `public/assets/images/products/moc toe oxford/moctoe oxford.glb` |
| Monkey Boots | `public/assets/images/products/monkey boots/monkey boots.glb` |
| Pantofel | *belum tersedia* |
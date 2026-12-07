# GOD_FILE.md — Peta Komentar Kode Project SHOESHOP.ID

> Indeks **peta komentar** seluruh kode first-party project
> **SHOESHOP.ID** (Laravel + Inertia + React / React Three Fiber).
> Setiap file source punya komentar header ("file ini isinya apa") dan komentar
> di atas setiap fungsi/method/komponen/seksi. Halaman ini merangkum **semua komentar itu**
> per file, agar maintainer/programmer cepat menemukan bagian kode yang dicari.

**Total file terdokumentasi: 188**

Cara pakai:
- Buka bagian area di Daftar Isi, cari path file-nya.
- Tiap blok file: **RINGKASAN** (apa isi file) lalu **KOMENTAR** (daftar symbol + tujuannya).
- Komentar lengkap (`@param`/`@return`, penjelasan panjang) ada langsung di file sumbernya.

## Ringkasan Area

| # | Area | Isi | File |
|---|------|-----|-----:|
| 1 | [1. app/Http + app/Providers + app/Mail](#1-app-http-app-providers-app-mail) | Controller (storefront & admin), Middleware keamanan, Service Provider, Mailable | 24 |
| 2 | [2. app/Models + app/Enums + app/Support + app/Console](#2-app-models-app-enums-app-support-app-console) | Model Eloquent + relasi/cast, Enum status, Helper/Support, Artisan Command | 26 |
| 3 | [3. app/Payments + app/Shipping + routes + bootstrap + scripts](#3-app-payments-app-shipping-routes-bootstrap-scripts) | Gateway pembayaran, provider pengiriman, definisi rute, bootstrap aplikasi, script util | 20 |
| 4 | [4. resources/js Components + lib + static + root](#4-resources-js-components-lib-static-root) | Komponen React (termasuk scene 3D React Three Fiber), custom hook, titik masuk frontend | 31 |
| 5 | [5. resources/js/Pages](#5-resources-js-pages) | Halaman-halaman Inertia: storefront Sketch, admin, auth, product | 23 |
| 6 | [6. config + database + resources/views](#6-config-database-resources-views) | Konfigurasi Laravel, migration/seeder, template Blade | 36 |
| 7 | [7. tests + resources/css](#7-tests-resources-css) | Test PHPUnit & E2E Playwright, serta stylesheet CSS | 28 |

## Daftar Isi

- [**1. app/Http + app/Providers + app/Mail**](#1-app-http-app-providers-app-mail) — 24 file
- [**2. app/Models + app/Enums + app/Support + app/Console**](#2-app-models-app-enums-app-support-app-console) — 26 file
- [**3. app/Payments + app/Shipping + routes + bootstrap + scripts**](#3-app-payments-app-shipping-routes-bootstrap-scripts) — 20 file
- [**4. resources/js Components + lib + static + root**](#4-resources-js-components-lib-static-root) — 31 file
- [**5. resources/js/Pages**](#5-resources-js-pages) — 23 file
- [**6. config + database + resources/views**](#6-config-database-resources-views) — 36 file
- [**7. tests + resources/css**](#7-tests-resources-css) — 28 file

---

## 1. app/Http + app/Providers + app/Mail

_Controller (storefront & admin), Middleware keamanan, Service Provider, Mailable_

### app/Http/Controllers/Admin/NewsletterController.php
RINGKASAN: Aksi admin untuk mengekspor seluruh pelanggan newsletter ke berkas CSV,
KOMENTAR:
- `class NewsletterController` — Menyediakan ekspor data pelanggan newsletter untuk admin.
- `export()` — Mengunduh seluruh pelanggan newsletter sebagai CSV secara streaming.
- `safeCsv()` — Cegah CSV/formula injection: sel yang dimulai dengan =, +, -, @, tab,

### app/Http/Controllers/Admin/OrderController.php
RINGKASAN: Panel admin untuk mengelola pesanan: daftar & pencarian, penugasan
KOMENTAR:
- `class OrderController` — Menyediakan operasi admin untuk pengelolaan pesanan.
- `index()` — Menampilkan daftar pesanan admin dengan filter pencarian dan tahap
- `assignShipment()` — Menugaskan kurir, layanan, nomor resi, dan biaya pengiriman ke pesanan.
- `updateStatus()` — Memperbarui status pengiriman pesanan beserta catatan dan lokasi.
- `updateStage()` — Memperbarui tahap produksi pesanan (mis. potong, jahit, QC) dan
- `markPayment()` — Menandai pembayaran (DP atau pelunasan) pesanan sebagai lunas secara manual
- `cancel()` — Membatalkan pesanan dari sisi admin beserta alasan pembatalannya.
- `footPhoto()` — Foto kaki bersifat privat; hanya admin yang boleh mengunduhnya.
- `payload()` — Payload dipakai dua jalur: props Inertia (SSR/test) dan JSON untuk SPA statis.
- `done()` — Mengemas respons sukses operasi admin dalam bentuk JSON atau redirect.
- `failed()` — Mengemas respons gagal operasi admin dalam bentuk JSON atau redirect.

### app/Http/Controllers/Admin/ProductController.php
RINGKASAN: CRUD produk untuk admin: daftar dengan pencarian & paginasi, pembuatan,
KOMENTAR:
- `class ProductController` — Mengelola data produk dari panel admin.
- `index()` — Menampilkan daftar produk terpaginasi dengan pencarian nama/slug.
- `store()` — Membuat produk baru setelah validasi data.
- `update()` — Memperbarui data produk yang ada setelah validasi.
- `destroy()` — Menghapus produk dari database.
- `validateProduct()` — Memvalidasi data produk (slug unik, harga, dst.) untuk create/update.
- `payload()` — Menyusun array ringkasan data produk untuk payload Inertia/JSON.
- `done()` — Mengemas respons sukses operasi produk dalam bentuk JSON (dengan data

### app/Http/Controllers/AuthController.php
RINGKASAN: Menangani seluruh alur autentikasi pengguna: login, registrasi, reset kata
KOMENTAR:
- `class AuthController` — Mengelola login, registrasi, reset kata sandi, dan logout.
- `create()` — Menampilkan form login.
- `store()` — Memproses percobaan login dengan kredensial email dan kata sandi.
- `register()` — Menampilkan form registrasi akun baru.
- `registerStore()` — Memproses pendaftaran akun baru tanpa membocorkan status email terdaftar.
- `redirectAfterAuth()` — Menentukan URL tujuan setelah autentikasi berhasil.
- `showForgotPassword()` — Menampilkan form lupa kata sandi.
- `sendResetLink()` — Mengirim tautan reset kata sandi ke email pengguna.
- `showResetPassword()` — Menampilkan form reset kata sandi beserta token dan email dari tautan.
- `resetPassword()` — Memvalidasi token lalu menyimpan kata sandi baru pengguna.
- `destroy()` — Mengeluarkan pengguna: logout, membatalkan sesi, dan memperbarui token CSRF.

### app/Http/Controllers/CartController.php
RINGKASAN: Mengelola keranjang belanja yang disimpan di session: menampilkan isi,
KOMENTAR:
- `class CartController` — Menangani operasi keranjang belanja berbasis session.
- `index()` — Menampilkan isi keranjang beserta subtotal.
- `store()` — Menambahkan produk (preset atau kustom) ke keranjang.
- `update()` — Mengubah jumlah (qty) sebuah item keranjang pada session.
- `destroy()` — Menghapus sebuah item dari keranjang pada session.
- `subtotal()` — Menghitung subtotal keranjang dari total unit tiap item dikali qty.

### app/Http/Controllers/CheckoutController.php
RINGKASAN: Menangani alur checkout: menampilkan halaman checkout, menghitung tarif
KOMENTAR:
- `class CheckoutController` — Mengelola proses checkout dari keranjang hingga pembuatan pesanan.
- `create()` — Menampilkan halaman checkout berisi ringkasan keranjang, tarif ekspedisi
- `shippingRates()` — Menghitung opsi tarif pengiriman berdasarkan kode pos tujuan dari keranjang aktif.
- `store()` — Membuat pesanan baru dari isi keranjang beserta item dan desainnya.
- `subtotal()` — Menghitung subtotal pesanan dari total unit tiap item dikali qty.
- `orderLimitError()` — Memeriksa batas jumlah pesanan aktif per pengguna dan kuota produksi harian.

### app/Http/Controllers/Controller.php
RINGKASAN: Controller dasar (abstract) yang diwarisi seluruh controller aplikasi.
KOMENTAR:
- `Controller dasar aplikasi.` — Controller dasar aplikasi.
- `Memungkinkan pemanggilan $this->authorize() untu` — Memungkinkan pemanggilan $this->authorize() untuk otorisasi policy.
- `Memungkinkan dispatch job ke antrean lewat $this` — Memungkinkan dispatch job ke antrean lewat $this->dispatch().
- `Memungkinkan pemakaian $this->validate() di dala` — Memungkinkan pemakaian $this->validate() di dalam controller.

### app/Http/Controllers/DemoController.php
RINGKASAN: Menyediakan alur simulasi untuk mode demo: membayar, menggagalkan, serta
KOMENTAR:
- `class DemoController` — Mengelola simulasi pembayaran dan progres pesanan dalam mode demo.
- `showPayment()` — Menampilkan halaman simulasi pembayaran untuk sebuah payment demo.
- `pay()` — Mensimulasikan pembayaran berhasil: menandai payment lunas via
- `fail()` — Mensimulasikan pembayaran gagal dengan menandai payment demo sebagai failed.
- `advanceOrder()` — Tombol presentasi untuk menaikkan tahap produksi dan pengiriman
- `ensureEnabled()` — Mencegah akses demo bila mode demo tidak diaktifkan.
- `ensureOwner()` — Memastikan pesanan hanya bisa diakses pemiliknya.
- `done()` — Mengemas respons selesai aksi demo dalam bentuk JSON atau redirect

### app/Http/Controllers/InvoiceController.php
RINGKASAN: Menyajikan halaman invoice pesanan (view HTML siap cetak) dengan
KOMENTAR:
- `class InvoiceController` — Menampilkan invoice pesanan kepada pemilik atau admin.
- `show()` — Menampilkan invoice pesanan beserta item, pembayaran, pengiriman, dan user.

### app/Http/Controllers/NewsletterController.php
RINGKASAN: Menangani pendaftaran langganan newsletter dari publik, termasuk
KOMENTAR:
- `class NewsletterController` — Mengelola pendaftaran langganan newsletter.
- `store()` — Menyimpan email pelanggan baru ke daftar langganan.

### app/Http/Controllers/OrderController.php
RINGKASAN: Menampilkan dashboard pesanan milik pengguna beserta pelacakan, status
KOMENTAR:
- `class OrderController` — Menyajikan daftar pesanan pengguna dan penanganan pembatalannya.
- `index()` — Menampilkan seluruh pesanan milik pengguna lengkap dengan ringkasan
- `cancel()` — Membatalkan pesanan milik pengguna selama masih menunggu pembayaran.
- `cancelResponse()` — Mengemas respons hasil pembatalan dalam bentuk JSON atau redirect

### app/Http/Controllers/PaymentController.php
RINGKASAN: Memulai pembayaran DP dan pelunasan untuk pesanan, menyinkronkan status
KOMENTAR:
- `class PaymentController` — Mengelola pembayaran DP/pelunasan dan callback gateway pembayaran.
- `payDp()` — Memulai pembayaran uang muka (DP) untuk pesanan milik pengguna.
- `paySettlement()` — Memulai pembayaran pelunasan sisa tagihan untuk pesanan milik pengguna.
- `sync()` — Menyinkronkan status pembayaran tertunda dengan gateway pembayaran.
- `notification()` — Menerima webhook notifikasi pembayaran dari gateway Midtrans.
- `startPayment()` — Alur umum memulai pembayaran: memastikan kepemilikan, membuat payment
- `ensureOwner()` — Memastikan pesanan hanya bisa diakses pemiliknya (403 bila bukan).

### app/Http/Controllers/ProductController.php
RINGKASAN: Menampilkan daftar produk yang terbit dan halaman detail produk beserta
KOMENTAR:
- `class ProductController` — Menyajikan katalog dan halaman detail produk.
- `index()` — Menampilkan daftar produk yang sudah dipublikasikan.
- `show()` — Menampilkan detail satu produk beserta opsi kustomisasinya.

### app/Http/Controllers/ProfileController.php
RINGKASAN: Mengelola profil pengguna: data akun, kata sandi, foto profil, ukuran kaki,
KOMENTAR:
- `class ProfileController` — Mengelola data profil, keamanan akun, ukuran kaki, dan alamat pengguna.
- `show()` — Menampilkan halaman profil berisi data user, daftar alamat, dan status verifikasi.
- `update()` — Memperbarui data profil (nama, email, telepon).
- `updatePassword()` — Mengganti kata sandi setelah memverifikasi kata sandi saat ini.
- `avatar()` — Menayangkan file foto profil pengguna dari disk public dengan cache privat.
- `updateAvatar()` — Mengunggah foto profil baru (maks 2MB) dan menghapus foto lama.
- `destroyAvatar()` — Menghapus foto profil pengguna dari disk dan mengosongkan path-nya.
- `updateMeasurements()` — Menyimpan biodata dan ukuran kaki pengguna untuk acuan pembuatan sepatu.
- `storeAddress()` — Menambahkan alamat pengiriman baru; menjadi alamat utama bila diminta
- `updateAddress()` — Memperbarui alamat milik pengguna; set default bila diminta.
- `destroyAddress()` — Menghapus alamat milik pengguna; bila alamat utama terhapus, alamat
- `defaultAddress()` — Menetapkan alamat tertentu sebagai alamat utama pengguna.
- `userPayload()` — Menyusun array ringkasan data user untuk payload Inertia/JSON.
- `validateAddress()` — Memvalidasi data alamat yang dikirim pengguna.
- `authorizeAddress()` — Memastikan alamat hanya bisa diubah oleh pemiliknya (403 bila bukan).
- `clearOtherDefaults()` — Menghapus status alamat utama dari seluruh alamat lain milik user.
- `addressResponse()` — Mengemas respons operasi alamat dalam bentuk JSON atau redirect

### app/Http/Controllers/SitemapController.php
RINGKASAN: Menghasilkan sitemap.xml dan robots.txt secara dinamis dari halaman statis,
KOMENTAR:
- `class SitemapController` — Menyajikan file sitemap dan robots untuk mesin pencari.
- `sitemap()` — Menghasilkan sitemap.xml dari URL halaman statis, model sketch, dan produk terbit.
- `robots()` — Menghasilkan robots.txt yang mengizinkan perayapan umum namun

### app/Http/Controllers/VerificationController.php
RINGKASAN: Menangani verifikasi email pengguna: menampilkan pemberitahuan, mengirim
KOMENTAR:
- `class VerificationController` — Mengelola alur verifikasi alamat email pengguna.
- `notice()` — Menampilkan halaman pemberitahuan verifikasi email, atau langsung
- `send()` — Mengirim ulang tautan verifikasi email ke alamat pengguna.
- `verify()` — Memproses tautan verifikasi email: memvalidasi id dan hash pengguna,

### app/Http/Middleware/EnsureUserIsAdmin.php
RINGKASAN: Middleware yang membatasi akses ke rute admin hanya untuk pengguna
KOMENTAR:
- `class EnsureUserIsAdmin` — Batasi akses ke panel admin. Daftar admin dikelola lewat `php artisan admin:make`.
- `handle()` — Memastikan permintaan berasal dari admin terautentikasi sebelum lanjut.

### app/Http/Middleware/HandleInertiaRequests.php
RINGKASAN: Middleware Inertia yang menentukan root view dan membagikan data global
KOMENTAR:
- `class HandleInertiaRequests` — Mengatur berbagi data global untuk halaman Inertia.
- `rootView()` — Nama template Blade yang menjadi akar setiap halaman Inertia.
- `version()` — Menentukan versi aset saat ini untuk deteksi perubahan pada sisi klien.
- `share()` — Membagikan data global ke seluruh halaman Inertia: nama aplikasi,

### app/Http/Middleware/PreventPrivateResponseCaching.php
RINGKASAN: Middleware yang menambahkan header anti-cache pada respons yang berisi
KOMENTAR:
- `class PreventPrivateResponseCaching` — Halaman/JSON yang berisi data pribadi (pesanan, alamat, profil, keranjang)
- `handle()` — Menandai respons sebagai no-store/private bila permintaan bersifat privat.

### app/Http/Middleware/RequireVerifiedEmail.php
RINGKASAN: Middleware yang mewajibkan email terverifikasi sebelum mengakses rute
KOMENTAR:
- `class RequireVerifiedEmail` — Membatasi akses pada pengguna yang email-nya belum terverifikasi.
- `handle()` — Mengarahkan pengguna dengan email belum terverifikasi ke halaman

### app/Http/Middleware/SecurityHeaders.php
RINGKASAN: Middleware yang memasang header keamanan dasar (anti-sniffing, frame,
KOMENTAR:
- `class SecurityHeaders` — Header keamanan dasar untuk semua respons HTML/JSON.
- `handle()` — Menambahkan header keamanan standar ke respons (CSP hanya bila diaktifkan).

### app/Mail/OrderMail.php
RINGKASAN: Mailable berantrean untuk mengirim notifikasi terkait pesanan (perubahan
KOMENTAR:
- `class OrderMail` — Email notifikasi pesanan yang dapat dikustomisasi isinya.
- `__construct()` — Menyiapkan email notifikasi pesanan dengan konten yang dapat diatur.
- `envelope()` — Menentukan envelope email (subjek).
- `content()` — Menentukan konten email (view dan data yang diteruskan ke template).

### app/Providers/AppServiceProvider.php
RINGKASAN: Provider aplikasi utama: mengamankan konfigurasi produksi (debug, HTTPS),
KOMENTAR:
- `class AppServiceProvider` — Menyiapkan keamanan runtime, trusted proxies, dan rate limiter aplikasi.
- `boot()` — Menjalankan konfigurasi saat boot: memaksa mode aman di produksi,

### app/Providers/PaymentServiceProvider.php
RINGKASAN: Provider layanan yang mengikat kontrak PaymentGateway ke implementasi
KOMENTAR:
- `class PaymentServiceProvider` — Mengatur binding gateway pembayaran ke dalam container aplikasi.
- `register()` — Mengikat interface PaymentGateway ke gateway demo atau Midtrans

---

## 2. app/Models + app/Enums + app/Support + app/Console

_Model Eloquent + relasi/cast, Enum status, Helper/Support, Artisan Command_

### app/Console/Commands/CheckAssetsCommand.php
RINGKASAN: Command `assets:check` untuk memastikan semua aset 3D wajib tersedia
KOMENTAR:
- `class CheckAssetsCommand` — Sebagian aset 3D berukuran besar dan sengaja tidak masuk git
- `Daftar path aset 3D yang wajib ada, relatif terh` — Daftar path aset 3D yang wajib ada, relatif terhadap root project.
- `handle()` — Periksa tiap aset wajib, tampilkan ukurannya, dan beri peringatan bila

### app/Console/Commands/DemoResetCommand.php
RINGKASAN: Command `demo:reset` untuk membersihkan order hasil mode demo beserta
KOMENTAR:
- `class DemoResetCommand` — Pembersih data uji/demo agar database demo kembali bersih.
- `handle()` — Cari order demo, minta konfirmasi (kecuali --force), hapus dalam satu

### app/Console/Commands/MakeAdminCommand.php
RINGKASAN: Command `admin:make` untuk memberi atau mencabut akses panel admin
KOMENTAR:
- `class MakeAdminCommand` — Pengelola flag is_admin user lewat CLI.
- `handle()` — Cari user berdasarkan email lalu set flag admin sesuai opsi --revoke.

### app/Console/Commands/SecurityCheckCommand.php
RINGKASAN: Command `security:check` untuk mengaudit setting keamanan penting
KOMENTAR:
- `class SecurityCheckCommand` — Cek cepat postur keamanan sebelum deploy. Tidak mengubah apa pun —
- `handle()` — Susun tabel audit setting kritis dan soroti item berbahaya yang
- `badge()` — Peta kode status ke label berwarna untuk kolom Status di tabel.

### app/Console/Commands/ShippingAssignCommand.php
RINGKASAN: Command `shipping:assign` untuk menyimpan data pengiriman (kurir,
KOMENTAR:
- `class ShippingAssignCommand` — Command untuk mengaitkan kurir dan nomor resi ke order.
- `handle()` — Validasi order, kurir, dan nomor resi, lalu simpan shipment melalui tracker.

### app/Console/Commands/ShippingBackfillCommand.php
RINGKASAN: Command `shipping:backfill` untuk mengisi production_stage order lama
KOMENTAR:
- `class ShippingBackfillCommand` — Pemeta ulang status order lama ke tahap produksi baru.
- `handle()` — Data lama tidak punya production_stage (default "queued"). Command ini

### app/Console/Commands/ShippingStageCommand.php
RINGKASAN: Command `shipping:stage` untuk memajukan tahap produksi internal sebuah
KOMENTAR:
- `class ShippingStageCommand` — Command pengubah tahap produksi pesanan.
- `handle()` — Validasi order & tahap, lalu serahkan perubahan ke ShipmentTracker.

### app/Console/Commands/ShippingStatusCommand.php
RINGKASAN: Command `shipping:status` untuk mengubah status pengiriman sebuah order
KOMENTAR:
- `class ShippingStatusCommand` — Command pengubah status pengiriman manual (tanpa provider otomatis).
- `handle()` — Pastikan order sudah punya shipment, lalu ubah status lewat tracker dan

### app/Console/Commands/ShippingSyncCommand.php
RINGKASAN: Command `shipping:sync` untuk menarik status resi dari provider tracking
KOMENTAR:
- `class ShippingSyncCommand` — Command sinkronisasi status pengiriman dari provider.
- `handle()` — Ambil shipment yang masih aktif & belum melewati batas gagal, lalu

### app/Enums/ProductionStage.php
RINGKASAN: Enum tahap produksi internal sepatu — sepenuhnya milik toko, terpisah
KOMENTAR:
- `class ProductionStage` — Tahap produksi internal. Ini 100% data milik toko — tidak bergantung kurir.
- `Pesanan tercatat, menunggu DP.` — Pesanan tercatat, menunggu DP.
- `Tahap memola & memotong kulit.` — Tahap memola & memotong kulit.
- `Tahap menjahit upper.` — Tahap menjahit upper.
- `Tahap memasang sol.` — Tahap memasang sol.
- `Tahap pemeriksaan mutu.` — Tahap pemeriksaan mutu.
- `Lolos QC, siap diserahkan ke kurir.` — Lolos QC, siap diserahkan ke kurir.
- `Paket sudah diserahkan ke kurir.` — Paket sudah diserahkan ke kurir.
- `Paket diterima penerima.` — Paket diterima penerima.
- `Paket dikembalikan ke toko.` — Paket dikembalikan ke toko.
- `label()` — Label singkat tahap ini untuk ditampilkan di UI.
- `description()` — Deskripsi panjang tahap ini, menjelaskan apa yang terjadi di tahap tsb.
- `timeline()` — Urutan langkah untuk timeline.
- `index()` — Posisi tahap ini dalam urutan timeline (0-based). Tahap di luar
- `isAtLeast()` — Apakah tahap ini sudah sama atau lebih maju dari tahap lain.
- `fromLegacyOrderStatus()` — Status order lama → tahap produksi (untuk data yang sudah ada).
- `options()` — Daftar semua tahap dalam bentuk pasangan value/label untuk dropdown.

### app/Enums/ShipmentStatus.php
RINGKASAN: Enum status pengiriman ternormalisasi lintas kurir, dipakai untuk
KOMENTAR:
- `class ShipmentStatus` — Status pengiriman yang sudah dinormalisasi. Jangan pernah menyimpan string
- `Menunggu penjemputan kurir.` — Menunggu penjemputan kurir.
- `Paket sudah dijemput kurir.` — Paket sudah dijemput kurir.
- `Paket dalam perjalanan.` — Paket dalam perjalanan.
- `Paket sedang diantar ke penerima.` — Paket sedang diantar ke penerima.
- `Paket diterima penerima.` — Paket diterima penerima.
- `Pengiriman gagal.` — Pengiriman gagal.
- `Paket dikembalikan ke pengirim.` — Paket dikembalikan ke pengirim.
- `label()` — Label status yang ramah dibaca untuk UI.
- `isFinal()` — Apakah status ini final (tidak akan berubah lagi lewat sinkronisasi).
- `fromString()` — Petakan string bebas jadi enum; nilai tak dikenal jatuh ke Pending.
- `options()` — Daftar semua status dalam bentuk pasangan value/label untuk dropdown.

### app/Models/Address.php
RINGKASAN: Menyimpan alamat pengiriman milik satu user; satu user bisa punya banyak
KOMENTAR:
- `class Address` — Model alamat pengiriman yang terhubung ke satu user.
- `fillable()` — Kolom yang boleh diisi massal saat menyimpan alamat baru.
- `casts()` — Cast kolom ke tipe asli: is_default jadi boolean.
- `user()` — Relasi: alamat ini dimiliki oleh satu user.

### app/Models/CustomizationOption.php
RINGKASAN: Satu pilihan kustomisasi (mis. warna jahitan, jenis kulit) milik sebuah
KOMENTAR:
- `class CustomizationOption` — Model opsi kustomisasi sepatu yang digabungkan ke harga akhir item.
- `guarded()` — Semua kolom boleh diisi massal kecuali primary key.
- `casts()` — Cast angka dan flag ke tipe asli.
- `Kategori elemen sepatu yang bisa dikustomisasi →` — Kategori elemen sepatu yang bisa dikustomisasi → label yang tampil ke user.
- `product()` — Relasi: opsi ini dimiliki oleh satu product.
- `getCategoryLabelAttribute()` — Accessor `category_label`: label kategori yang ramah dibaca, dengan

### app/Models/Design.php
RINGKASAN: Menyimpan konfigurasi sepatu hasil kustomisasi (desain 3D) berdasarkan
KOMENTAR:
- `class Design` — Model desain kustom: fingerprint konfigurasi + isi konfigurasi mentah.
- `fillable()` — Kolom yang boleh diisi massal saat menyimpan desain.
- `casts()` — Cast: kolom configuration disimpan sebagai JSON lalu dibaca jadi array.
- `orderItems()` — Relasi: satu desain bisa dipakai oleh banyak item order.

### app/Models/NewsletterSubscriber.php
RINGKASAN: Menyimpan pendaftar newsletter: email, sumber pendaftaran, metadata
KOMENTAR:
- `class NewsletterSubscriber` — Model pendaftar newsletter beserta status konfirmasinya.
- `fillable()` — Kolom yang boleh diisi massal saat mendaftarkan email.
- `casts()` — Cast: waktu konfirmasi email dibaca sebagai datetime.

### app/Models/Order.php
RINGKASAN: Model utama pesanan: menyimpan identitas, alamat, rincian pembayaran
KOMENTAR:
- `class Order` — Model pesanan sepatu, jantung alur checkout → produksi → pengiriman.
- `fillable()` — Kolom snapshot pesanan: nomor invoice, status pembayaran/produksi,
- `casts()` — Cast kolom penting: enum tahap produksi, angka rupiah ke integer,
- `user()` — Relasi: order ini dimiliki satu user (pemesan).
- `items()` — Relasi: order punya banyak item (sepatu preset / custom).
- `shipment()` — Relasi: order punya satu data pengiriman (kurir + resi).
- `payments()` — Relasi: order punya banyak pembayaran (DP, pelunasan), terbaru di awal.
- `latestDpPayment()` — Relasi: pembayaran DP terakhir milik order ini (latestOfMany).
- `latestSettlementPayment()` — Relasi: pembayaran pelunasan terakhir milik order ini (latestOfMany).

### app/Models/OrderItem.php
RINGKASAN: Satu baris item dalam order: sepatu preset atau custom, beserta ukuran,
KOMENTAR:
- `class OrderItem` — Model item order (line item) yang merinci produk yang dibeli.
- `fillable()` — Kolom snapshot item order: identitas produk, desain kustom, ukuran,
- `casts()` — Cast: konfigurasi & fit (JSON) jadi array; komponen harga jadi integer.
- `order()` — Relasi: item ini bagian dari satu order.
- `design()` — Relasi: item custom merujuk ke satu desain kustomisasi (null untuk preset).

### app/Models/OrderShipment.php
RINGKASAN: Data pengiriman satu order: kurir, resi, status kirim ternormalisasi,
KOMENTAR:
- `class OrderShipment` — Model pengiriman yang menyimpan status kurir dan histori sinkronisasinya.
- `fillable()` — Kolom data pengiriman, termasuk payload mentah provider dan
- `casts()` — Cast kolom: status jadi enum ShipmentStatus, payload jadi array,
- `order()` — Relasi: pengiriman ini milik satu order.
- `events()` — Relasi: pengiriman punya banyak event tracking, terbaru di awal
- `hasTrackingNumber()` — Apakah shipment sudah punya nomor resi/AWB yang terisi.
- `isDelivered()` — Apakah status pengiriman sudah sampai ke penerima.

### app/Models/OrderTrackingEvent.php
RINGKASAN: Model satu kejadian pelacakan pengiriman (snapshot status + lokasi + waktu) milik sebuah OrderShipment.
KOMENTAR:
- `class OrderTrackingEvent` — Menyimpan riwayat pelacakan kurir per shipment. Tiap baris = satu event (mis. "diterima gudang").
- `fillable()` — Kolom yang boleh diisi massal: status, deskripsi, lokasi, waktu, sumber, kunci dedupe, dan payload mentah.
- `casts()` — Casting atribut: status → Enum ShipmentStatus, occurred_at → datetime, raw → array.
- `shipment()` — Relasi ke shipment induk tempat event pelacakan ini menempel.

### app/Models/Payment.php
RINGKASAN: Catatan pembayaran order: DP atau pelunasan, status, nominal, token
KOMENTAR:
- `class Payment` — Model transaksi pembayaran yang terhubung ke satu order.
- `Jenis pembayaran` — Jenis pembayaran: uang muka (DP).
- `Jenis pembayaran` — Jenis pembayaran: pelunasan sisa tagihan.
- `Status pembayaran` — Status pembayaran: menunggu pembayaran.
- `Status pembayaran` — Status pembayaran: sudah dibayar/lunas.
- `Status pembayaran` — Status pembayaran: kedaluwarsa sebelum dibayar.
- `Status pembayaran` — Status pembayaran: gagal diproses.
- `Status pembayaran` — Status pembayaran: dana dikembalikan.
- `fillable()` — Kolom pembayaran, termasuk token/redirect gateway dan payload mentah.
- `casts()` — Cast kolom: nominal integer, waktu jadi datetime, payload jadi array.
- `order()` — Relasi: pembayaran ini milik satu order.
- `verifier()` — Relasi: admin (user) yang memverifikasi pembayaran manual.
- `isPending()` — Apakah pembayaran masih menunggu penyelesaian.

### app/Models/Product.php
RINGKASAN: Produk sepatu yang dijual: nama, slug, harga dasar, berat, status
KOMENTAR:
- `class Product` — Model produk katalog sepatu.
- `guarded()` — Semua kolom boleh diisi massal kecuali primary key.
- `casts()` — Cast kolom harga/berat ke integer dan flag publikasi ke boolean.
- `customizationOptions()` — Relasi: produk punya banyak opsi kustomisasi (warna, material, dll).
- `customizationByCategory()` — Kelompokkan opsi kustomisasi berdasarkan kategorinya agar mudah

### app/Models/User.php
RINGKASAN: Akun pengguna/pelanggan: kredensial, kontak, data tubuh & kaki untuk
KOMENTAR:
- `class User` — Model pengguna yang juga dipakai untuk autentikasi & verifikasi email.
- `fillable()` — Kolom profil yang boleh diisi massal, mencakup identitas, kontak,
- `hidden()` — Kolom yang disembunyikan saat serialisasi agar tidak pernah bocor.
- `casts()` — Cast: password otomatis di-hash, tanggal & pengukuran ke tipe asli,
- `orders()` — Relasi: user punya banyak order.
- `addresses()` — Relasi: user punya banyak alamat tersimpan.
- `defaultAddress()` — Ambil alamat default untuk checkout; bila belum ditandai default,
- `sendEmailVerificationNotification()` — Kirim email verifikasi hanya jika fitur verifikasi diaktifkan di

### app/Support/DemoMode.php
RINGKASAN: Gerbang tunggal untuk menentukan apakah mode pembayaran demo boleh aktif,
KOMENTAR:
- `class DemoMode` — Helper statis untuk mengecek status mode demo pembayaran.
- `enabled()` — Mode demo hanya boleh aktif di luar produksi, meskipun flag .env

### app/Support/OrderNotifier.php
RINGKASAN: Pusat notifikasi pesanan: mengirim email (antrean) dan WhatsApp lewat
KOMENTAR:
- `class OrderNotifier` — Pengirim notifikasi multi-kanal untuk event penting sebuah order.
- `orderCreated()` — Kabari pelanggan bahwa pesanan dibuat dan menunggu pembayaran DP.
- `paymentReceived()` — Kabari pelanggan bahwa DP atau pelunasan sudah diterima, dengan
- `shipmentUpdated()` — Kabari pelanggan bahwa status pengiriman berubah, opsional dengan catatan.
- `productionStageUpdated()` — Kabari pelanggan bahwa tahap produksi internal sudah maju.
- `send()` — Kirim satu notifikasi ke semua kanal aktif: email (bila user punya
- `sendWhatsapp()` — Kirim WhatsApp via Fonnte bila token & nomor valid serta lolos rate limit.
- `whatsappAllowed()` — Cek kuota kirim: satu pesan per order per menit dan batas harian
- `normalizePhone()` — Normalisasi nomor telepon Indonesia ke format 62xxx; string tanpa

### app/Support/OrderNumberGenerator.php
RINGKASAN: Pembuat nomor invoice berurutan per hari (format INV/YYYYMMDD/NNNNN)
KOMENTAR:
- `class OrderNumberGenerator` — Generator nomor invoice aman-konkurensi berbasis tabel order_counters.
- `next()` — Nomor invoice berurutan per hari. Counter dikunci supaya checkout

### app/Support/SketchCatalog.php
RINGKASAN: Pembaca katalog produk dari resources/data/catalog.json: daftar model,
KOMENTAR:
- `class SketchCatalog` — Akses data katalog sepatu (statik, di-cache per request).
- `Cache katalog dalam memori agar file hanya dibac` — Cache katalog dalam memori agar file hanya dibaca sekali per request.
- `catalog()` — Muat seluruh isi catalog.json (sekali per request) dan validasi
- `models()` — Daftar model sepatu sebagai map slug => data model.
- `options()` — Daftar kategori kustomisasi beserta pilihan harganya dari katalog.
- `elementsFor()` — Slug elemen kustomisasi yang berlaku untuk satu model sepatu.
- `find()` — Cari satu model berdasarkan slug atau slug preview; null bila tidak ada.
- `model()` — Ambil model atau batalkan request dengan 404 bila slug tidak ditemukan.
- `customLine()` — Susun satu baris keranjang untuk sepatu custom: hitung add-on tiap
- `presetLine()` — Susun satu baris keranjang untuk sepatu preset (tanpa kustomisasi),
- `configuratorPayload()` — Props halaman Product/Show (configurator 3D) dari katalog JSON.

---

## 3. app/Payments + app/Shipping + routes + bootstrap + scripts

_Gateway pembayaran, provider pengiriman, definisi rute, bootstrap aplikasi, script util_

### app/Payments/Contracts/PaymentGateway.php
RINGKASAN: Kontrak antarmuka gateway pembayaran (buat transaksi dan cek status).
KOMENTAR:
- `class PaymentGateway` — Kontrak semua gateway pembayaran (demo, Midtrans).
- `name()` — Nama gateway, dipakai sebagai nilai kolom payments.provider.
- `createCharge()` — Buat transaksi pembayaran dan kembalikan data minimal:
- `status()` — Ambil status transaksi langsung dari provider (untuk sandbox/lokal).

### app/Payments/DemoGateway.php
RINGKASAN: Gateway pembayaran mode demo tanpa API, untuk presentasi.
KOMENTAR:
- `class DemoGateway` — Gateway presentasi. Tidak memanggil API mana pun dan hanya boleh aktif
- `name()` — Nama gateway demo, selalu 'demo'.
- `createCharge()` — Buat charge demo tanpa memanggil API: hanya membuat token dan URL
- `status()` — Kembalikan status transaksi demo dari data Payment lokal dengan format

### app/Payments/MidtransGateway.php
RINGKASAN: Gateway pembayaran Midtrans (Snap) untuk transaksi DP dan pelunasan.
KOMENTAR:
- `class MidtransGateway` — Implementasi PaymentGateway untuk Midtrans Snap.
- `name()` — Nama gateway, selalu 'midtrans'.
- `createCharge()` — Buat transaksi Midtrans Snap dan kembalikan token, redirect_url,
- `status()` — Ambil status transaksi langsung dari API Midtrans berdasarkan order id

### app/Payments/PaymentGatewayException.php
RINGKASAN: Exception khusus kegagalan pembayaran / gateway.
KOMENTAR:
- `class PaymentGatewayException` — Dilempar saat operasi gateway pembayaran gagal atau input tidak valid

### app/Payments/PaymentService.php
RINGKASAN: Orkestrasi pembayaran order: DP, pelunasan, notifikasi, dan sinkronisasi.
KOMENTAR:
- `class PaymentService` — Service pembayaran order yang membungkus gateway aktif.
- `__construct()` — Gateway aktif disuntikkan lewat container.
- `gatewayName()` — Nama gateway pembayaran aktif.
- `dpAmount()` — Nominal DP dari order (minimal 0).
- `settlementAmount()` — Sisa pelunasan = total order dikurangi DP (minimal 0).
- `canPayDp()` — True bila order masih menunggu pembayaran DP.
- `canPaySettlement()` — True bila DP sudah dibayar dan pelunasan sudah dibuka.
- `settlementUnlocked()` — Pelunasan baru dibuka setelah sepatu siap dikirim, bukan langsung setelah DP.
- `startDp()` — Mulai pembayaran DP untuk order (tolak bila DP sudah dibayar).
- `startSettlement()` — Mulai pembayaran pelunasan setelah DP terbayar dan syarat terpenuhi.
- `start()` — Bungkus pembuatan payment dengan lock per order+tipe.
- `createPayment()` — Buat/lanjutkan payment pending lalu panggil gateway untuk charge.
- `handleNotification()` — Verifikasi signature notifikasi Midtrans (dukung rotasi key) lalu proses.
- `syncPayment()` — Sinkronkan status payment dengan menanyakan provider langsung.
- `markPaidManually()` — Tandai DP/pelunasan lunas manual oleh admin di dalam transaksi DB.
- `processPayload()` — Terapkan status dari payload ke payment & order secara idempoten.
- `applyPaid()` — Perbarui status bayar order lalu kirim notifikasi pelanggan.
- `mapState()` — Map transaction_status + fraud_status Midtrans ke status Payment.
- `ensureNotCancelled()` — Tolak operasi bila order sudah dibatalkan.
- `customer()` — Susun data customer (nama, telepon, email) dari order untuk gateway.
- `externalId()` — Buat external order id unik per order+tipe untuk gateway.

### app/Shipping/BiteshipProvider.php
RINGKASAN: Provider tracking pengiriman via API Biteship (stub siap dikonfigurasi).
KOMENTAR:
- `class BiteshipProvider` — STUB — siap diisi kredensial, tidak akan dipanggil sampai
- `name()` — Nama provider, selalu 'biteship'.
- `isConfigured()` — True bila BITESHIP_API_KEY tersedia di config.
- `track()` — Ambil riwayat pelacakan dari API Biteship. Tidak melempar exception untuk
- `mapResponse()` — TODO saat menyambungkan: sesuaikan dengan bentuk response Biteship.
- `createShipment()` — Buat order di Biteship (belum diimplementasi, selalu return null).
- `trackingUrl()` — URL pelacakan publik kurir dari config (deep link).

### app/Shipping/KiriminAjaProvider.php
RINGKASAN: Provider tracking pengiriman via API KiriminAja (stub siap dikonfigurasi).
KOMENTAR:
- `class KiriminAjaProvider` — STUB — siap diisi kredensial, tidak akan dipanggil sampai
- `name()` — Nama provider, selalu 'kiriminaja'.
- `isConfigured()` — True bila KIRIMINAJA_API_KEY tersedia di config.
- `track()` — Ambil riwayat pelacakan dari API KiriminAja. Tidak melempar exception
- `mapResponse()` — TODO saat menyambungkan: sesuaikan dengan bentuk response KiriminAja.
- `createShipment()` — Buat order di KiriminAja (belum diimplementasi, selalu return null).
- `trackingUrl()` — URL pelacakan publik kurir dari config (deep link).

### app/Shipping/ManualProvider.php
RINGKASAN: Provider tracking default tanpa API; status/resi diinput manual oleh admin.
KOMENTAR:
- `class ManualProvider` — Provider default: tanpa API sama sekali.
- `name()` — Nama provider, selalu 'manual'.
- `isConfigured()` — Selalu true: provider manual tidak butuh konfigurasi.
- `track()` — Tidak ada API tracking; status hanya bisa diperbarui admin.
- `createShipment()` — Tidak membuat shipment; kembalikan resi yang sudah diisi admin.
- `trackingUrl()` — URL pelacakan publik kurir dari config (deep link).

### app/Shipping/ShipmentTracker.php
RINGKASAN: Service pusat perubahan status pengiriman dan tahap produksi order.
KOMENTAR:
- `class ShipmentTracker` — Satu pintu untuk semua perubahan status pengiriman & produksi.
- `managerName()` — Nama provider aktif (manual/biteship/kiriminaja) untuk info di UI.
- `canAutoSync()` — True kalau provider aktif bisa sync otomatis.
- `assign()` — Buat / perbarui data pengiriman untuk sebuah order.
- `updateStatus()` — Ubah status pengiriman secara manual dan catat event-nya.
- `advanceProduction()` — Ubah tahap produksi internal.
- `sync()` — Tarik data dari provider (kalau dikonfigurasi) dan simpan event baru.
- `recordEvent()` — Simpan event, idempoten berdasarkan dedupe_key.
- `syncOrderStage()` — Status pengiriman tertentu menaikkan tahap produksi (tidak pernah menurunkan).
- `orderStatusForStage()` — Map tahap produksi → kolom orders.status (dipakai filter & badge lama).
- `timelinePayload()` — Payload timeline untuk UI: 8 langkah produksi + status pengiriman.
- `shipmentPayload()` — Susun payload pengiriman + timeline event untuk UI.
- `providerLabel()` — Label tampilan untuk kode provider pengiriman.

### app/Shipping/ShippingConfig.php
RINGKASAN: Helper pembacaan config kurir: nama, deep link, dan normalisasi status.
KOMENTAR:
- `class ShippingConfig` — Helper untuk membaca config/shipping.php.
- `courier()` — Ambil konfigurasi satu kurir (null bila tidak terdaftar).
- `courierName()` — Nama tampilan kurir, fallback ke kode uppercase.
- `deepLink()` — URL pelacakan resmi kurir, dengan :resi sudah diganti.
- `normalizeStatus()` — Normalisasi status mentah kurir/provider ke ShipmentStatus.
- `courierOptions()` — Daftar kurir untuk dropdown admin / select di form.
- `courierOptions()` — Daftar kurir (value+label) untuk dropdown admin / form.
- `cleanTrackingNumber()` — Bersihkan input resi: buang spasi di tepi dan spasi internal,
- `trackingNumberError()` — Validasi format resi. Mengembalikan pesan error, atau null kalau valid.

### app/Shipping/ShippingRateService.php
RINGKASAN: Layanan tarif pengiriman: tarif dinamis Biteship dengan fallback flat.
KOMENTAR:
- `class ShippingRateService` — Menghitung dan memvalidasi tarif kirim dari kode pos tujuan.
- `fallbackRates()` — Daftar tarif fallback flat dari config.
- `fallbackRate()` — Cari satu tarif fallback berdasarkan id.
- `ratesForPostal()` — Ambil tarif untuk kode pos tujuan. Mengembalikan fallback flat bila
- `resolve()` — Validasi ulang pilihan customer di server. Tarif tidak pernah diambil
- `canUseBiteship()` — True bila API key Biteship tersedia.
- `fetchBiteshipRates()` — Panggil API tarif Biteship lalu normalkan hasilnya.
- `normalizeItems()` — Ubah item keranjang menjadi payload item Biteship (berat & harga).

### app/Shipping/ShippingTrackingManager.php
RINGKASAN: Pemilih implementasi TrackingProvider berdasarkan konfigurasi.
KOMENTAR:
- `class ShippingTrackingManager` — Memilih implementasi TrackingProvider berdasarkan config.
- `provider()` — Ambil provider aktif (atau provider bernama tertentu).
- `resolve()` — Petakan nama provider ke instance implementasinya.
- `activeName()` — Nama provider aktif untuk info di UI.
- `canAutoSync()` — True kalau provider aktif punya API key valid → sync otomatis bisa jalan.

### app/Shipping/TrackingProvider.php
RINGKASAN: Kontrak provider tracking pengiriman (riwayat resi & status).
KOMENTAR:
- `class TrackingProvider` — Kontrak minimal yang harus dipenuhi provider tracking apa pun.
- `name()` — Nama provider, dipakai untuk kolom order_shipments.provider.
- `isConfigured()` — True kalau provider bisa melakukan sync otomatis (punya API key valid).
- `track()` — Ambil riwayat pelacakan untuk satu shipment.
- `createShipment()` — Buat shipment di sisi provider (opsional; null kalau tidak didukung).
- `trackingUrl()` — URL halaman pelacakan publik milik provider (opsional).

### app/Shipping/TrackingResult.php
RINGKASAN: Value object hasil pelacakan: event, status, dan URL.
KOMENTAR:
- `Hasil normalisasi dari provider tracking. Caller` — Hasil normalisasi dari provider tracking. Caller (ShipmentTracker) yang
- `__construct()` — 
- `success()` — Buat hasil sukses lengkap dengan event dan status terbaru.
- `failed()` — Buat hasil gagal karena error (network/HTTP/exception).
- `unavailable()` — Provider tidak aktif / belum dikonfigurasi — bukan error.
- `hasEvents()` — True bila ada event yang bisa ditampilkan.

### bootstrap/app.php
RINGKASAN: Titik bootstrap aplikasi: routing, middleware, dan penanganan exception.
KOMENTAR:
- `Daftarkan rute web, command, dan endpoint health` — Daftarkan rute web, command, dan endpoint health.
- `Middleware stack web, alias rute, dan pengecuali` — Middleware stack web, alias rute, dan pengecualian CSRF.
- `Alias middleware rute custom.` — Alias middleware rute custom.
- `Webhook Midtrans tanpa CSRF (diverifikasi lewat ` — Webhook Midtrans tanpa CSRF (diverifikasi lewat signature).
- `Konfigurasi penanganan exception (belum diubah).` — Konfigurasi penanganan exception (belum diubah).

### bootstrap/public-file-resolver.php
RINGKASAN: Resolver file statis aman untuk router `php -S` (server.php).
KOMENTAR:
- `Resolusi satu URI ke path file publik yang aman.` — Resolusi satu URI ke path file publik yang aman.

### routes/console.php
RINGKASAN: Definisi command Artisan kustom dan jadwal scheduler.
KOMENTAR:
- `Command contoh` — Command contoh: tampilkan kutipan penyemangat.

### routes/sketch.php
RINGKASAN: Rute halaman sketch/SPA (home, shop, customizer, legal).
KOMENTAR: -

### routes/web.php
RINGKASAN: Rute web utama aplikasi (auth, checkout, pembayaran, akun, admin).
KOMENTAR: -

### scripts/tools/check_seed.php
RINGKASAN: Verifikator data seed SQLite: produk dan opsi kustomisasi.
KOMENTAR: -

---

## 4. resources/js Components + lib + static + root

_Komponen React (termasuk scene 3D React Three Fiber), custom hook, titik masuk frontend_

### resources/js/Components/Parallax/index.jsx
RINGKASAN: Mesin parallax ringan: bus scroll rAF bersama, hook useParallax/usePointerParallax,
KOMENTAR:
- `onScroll()` — Handler scroll global: gabungkan banyak update layer ke dalam satu requestAnimationFrame.
- `subscribe()` — Daftarkan fungsi layer ke bus scroll; pasang listener scroll/resize saat subscriber pertama
- `prefersReduced()` — True bila user memilih reduced-motion; dipakai untuk mematikan animasi reveal.
- `useParallax()` — useParallax — translate a child based on the progress of its (untransformed)
- `usePointerParallax()` — usePointerParallax — writes smoothed `--pointer-x` / `--pointer-y` values
- `ParallaxElement()` — A normal-flow layer, with a stable parent for measuring scroll movement.
- `ParallaxLayer()` — ParallaxLayer — absolutely positioned child that floats inside a
- `ParallaxImage()` — ParallaxImage — background image that drifts (classic depth cue).
- `Reveal()` — Reveal — fade/slide element in when it enters the viewport.
- `Hero()` — Hero — full-bleed parallax hero for inner pages.
- `SectionHeading()` — SectionHeading — consistent parallax-style section intros.
- `Marquee()` — Marquee — infinite scrolling brand strip.

### resources/js/Components/ShoeConfigurator/ConfiguratorPanel.jsx
RINGKASAN: Panel kanan configurator: pilihan warna per kategori, rincian harga, dan tombol aksi (keranjang/share/reset).
KOMENTAR:
- `ICONS()` — Ikon FontAwesome per kategori kustomisasi (upper, sole, laces, dst).
- `SwatchColor()` — SwatchColor — satu kartu pilihan warna. Menampilkan kotak gradien (atau pola papan
- `shade()` — Terangkan/gelapkan warna hex sebesar pct (negatif = lebih gelap) untuk efek gradien swatch.
- `CategoryGroup()` — CategoryGroup — satu kelompok opsi untuk sebuah kategori (mis. "Kulit Upper").
- `PriceBreakdown()` — PriceBreakdown — ringkasan harga: harga dasar, daftar biaya tambahan per opsi terpilih,
- `Buttons()` — Buttons — tombol aksi panel: tambah ke keranjang (demo alert), share desain (demo),
- `ConfiguratorPanel()` — ConfiguratorPanel — kartu panel kustomisasi lengkap. Merender header (jumlah mesh siap),

### resources/js/Components/ShoeConfigurator/LayeredShoePreview.jsx
RINGKASAN: Preview sepatu 2D berlapis: susun PNG per bagian sesuai layer_config, dengan fallback shape SVG bila PNG belum ada.
KOMENTAR:
- `loadLayerConfig()` — Ambil layer_config.json untuk sebuah model (cache di memori agar fetch tak berulang).
- `useFileExists()` — useFileExists — hook yang mengembalikan fungsi exists(url) untuk cek file (HEAD)
- `SoleShape()` — SoleShape — gambar SVG sol luar (fallback) dengan warna hex pilihan; kontur beda untuk chelsea.
- `InsoleShape()` — InsoleShape — gambar SVG sol dalam (fallback) dengan warna hex dan garis jahitan.
- `UpperShape()` — UpperShape — gambar SVG badan upper (fallback) dengan gradien, tekstur kulit, jahitan; beda untuk chelsea.
- `LacesShape()` — LacesShape — gambar SVG tali sepatu (fallback) dengan pola silang sesuai warna hex.
- `EyeletsShape()` — EyeletsShape — gambar SVG eyelet logam (fallback) dalam dua kolom, memakai gradien metalik.
- `PullTabShape()` — PullTabShape — gambar SVG pull tab belakang (fallback) dengan loop kecil.
- `StitchingShape()` — StitchingShape — gambar SVG garis jahitan (fallback); pakai kontras otomatis bila tanpa hex.
- `ShapeFromKey()` — ShapeFromKey — pemilih shape SVG fallback berdasarkan key layer (sole/upper/laces/dst).
- `Layer()` — Layer — merender satu lapisan: coba tampilkan PNG kustom (cek HEAD), jika tidak ada
- `LayeredShoePreview()` — LayeredShoePreview — komponen utama preview 2D berlapis. Memuat config per model, menyusun

### resources/js/Components/ShoeConfigurator/PhotorealRecoloringPreview.jsx
RINGKASAN: Preview rekolor fotoreal: mewarnai ulang FOTO asli per-region via Canvas 2D sambil mempertahankan luminance (tekstur/bayangan).
KOMENTAR:
- `rgbToHsl()` — Konversi RGB (0..255) ke HSL (h,s,l masing-masing 0..1).
- `hue2rgb()` — Helper konversi hue ke kanal RGB untuk hslToRgb (algoritma standar HSL).
- `hslToRgb()` — Konversi HSL (0..1) ke RGB 8-bit (0..255).
- `hexToHsl()` — Parse string hex (#rrggbb) ke [h,s,l]; mengembalikan null bila format tidak valid.
- `loadImage()` — Muat gambar sebagai HTMLImageElement (crossOrigin anonymous) dan resolve saat siap.
- `svgMaskDataUriFor()` — Bangun data URI SVG mask untuk sebuah kategori sebagai fallback bila PNG mask belum dibuat.
- `PhotorealRecoloringPreview()` — PhotorealRecoloringPreview — renderer rekolor fotoreal berbasis Canvas 2D.
- `ensureMask()` — Pastikan mask untuk kategori tersedia (cache). Coba PNG mask kustom dulu; jika tidak ada,
- `composite()` — Composite — inti "pixel shader". Gambar ulang foto base lalu, per region berurutan z_index,

### resources/js/Components/ShoeConfigurator/ShoeModel.jsx
RINGKASAN: Canvas konfigurator 3D (R3F): memuat GLB, memilih strategi pewarnaan per-mesh atau heuristic clipping, dan menampilkan scene studio interaktif.
KOMENTAR:
- `regionPlanesFor()` — Tentukan daftar clipping plane (THREE.Plane) untuk membatasi region kategori dalam bounding box model.
- `applyColorToMaterial()` — Terapkan warna/roughness/metalness opsi ke material (dengan snapshot warna dasar agar bisa kembali).
- `ShoeModelMeshStrategy()` — Strategi A — pewarnaan presisi per-mesh. Menormalkan nama mesh (mesh_upper, sole(region), dst),
- `ClippedRegion()` — ClippedRegion — render satu region model dengan clipping plane + warna opsi kategori (Strategi B).
- `ClippedGroup()` — ClippedGroup — bungkus children dalam <group> dan set clippingPlanes + opacity pada seluruh
- `ShoeModelHeuristicStrategy()` — Strategi B — heuristic clipping untuk GLB dengan 1-2 mesh gabungan. Menyiapkan scene + bounding box
- `FullShoeModel()` — FullShoeModel — render seluruh model utuh tanpa kliping/warna (mode "model utuh").
- `ShoeModelRaw()` — ShoeModelRaw — clone scene GLB, hitung ukuran bounding box & skala auto-fit, lalu pilih strategi
- `ShoeModel()` — ShoeModel — bungkus ShoeModelRaw dalam <Suspense> dengan fallback teks "Memuat aset..." di canvas.
- `LoaderBar()` — LoaderBar — menyinkronkan progress useProgress ke lebar .loading-bar dan class loading pada container.
- `AutoRotateIdle()` — AutoRotateIdle — memutar kamera perlahan setelah 3,5 dtk tanpa interaksi (pointerdown/wheel/keydown)
- `ShoeConfiguratorCanvas()` — ShoeConfiguratorCanvas — Canvas utama konfigurator 3D: pencahayaan studio, model (ShoeModel),

### resources/js/Components/ShoeConfigurator/index.jsx
RINGKASAN: Orkestrator halaman kustomisasi: memilih mode preview (3D / photo HSL / 2D layered),
KOMENTAR:
- `class CanvasErrorBoundary` — CanvasErrorBoundary — error boundary khusus canvas 3D. Menangkap error render WebGL/GLB
- `ShoeConfigurator()` — ShoeConfigurator — komponen utama halaman custom. Mengambil keputusan mode preview
- `PlaceholderNotReady()` — Placeholder saat GLB belum tersedia; menampilkan checklist pipeline Blender.
- `ModePill()` — Tombol pil mode (auto/3d/photo/2d); menandai mode aktif dan badge AUTO.

### resources/js/Components/ShoeConfigurator/resolveAssetUrl.js
RINGKASAN: Resolusi URL aset statis (GLB, tekstur) agar tetap di-serve lewat server Laravel (range request) di dev & prod.
KOMENTAR:
- `resolveStaticAssetViteDevUrl()` — Kembalikan URL aset apa adanya (relatif terhadap origin APP_URL). File statis besar
- `resolveHeadRequestViteDevUrl()` — Alias resolusi URL untuk request HEAD (cek ketersediaan GLB); perilakunya identik.

### resources/js/Components/ShoeConfigurator/useShoeStore.js
RINGKASAN: Store Zustand kustomisasi sepatu: produk aktif, opsi terpilih per kategori, harga dasar, dan helper format/total Rupiah.
KOMENTAR:
- `DEFAULT_STATE()` — State awal store sebelum produk diinisialisasi.
- `pickDefault()` — Pilih opsi default tiap kategori (prioritas opsi is_default, jika tidak ada pakai opsi pertama).
- `fmt()` — Format angka menjadi mata uang Rupiah (id-ID, tanpa desimal).
- `calcTotal()` — Hitung total harga = harga dasar + seluruh tambahan harga opsi terpilih.
- `useShoeStore()` — useShoeStore — store global kustomisasi sepatu. Menyimpan data produk aktif, pilihan user,

### resources/js/Components/Sketch/ColorSwatches.jsx
RINGKASAN: Pemilih warna produk berupa deretan swatch bulat (radio group) untuk kartu katalog dan preview.
KOMENTAR:
- `DEFAULT_VARIANTS()` — Swatch bawaan bila produk tidak punya daftar varian warna.
- `resolveVariants()` — Ambil daftar varian warna dari produk (color_variants / variants) atau fallback default.
- `ColorSwatches()` — ColorSwatches — deretan tombol swatch warna (role radiogroup) dengan state terkontrol

### resources/js/Components/Sketch/GalleryCarousel.jsx
RINGKASAN: Carousel foto horizontal (scroll-snap) dengan tombol prev/next, dots, dan badge overlay untuk kartu produk.
KOMENTAR:
- `GalleryCarousel()` — GalleryCarousel — galeri horizontal yang bisa di-swipe (scroll-snap),
- `scrollToIndex()` — Scroll track ke slide ke-i (di-clamp ke rentang valid) dengan animasi halus.
- `handleScroll()` — Sinkronkan index aktif dengan posisi scroll track (dipanggil saat user swipe/scroll).

### resources/js/Components/Sketch/HomeShoeScene.jsx
RINGKASAN: Scene R3F hero/cerita homepage: model sepatu 3D yang bergerak mengikuti scroll & pointer, plus camera rig.
KOMENTAR:
- `MODEL_URL()` — Path model GLB yang dipakai scene homepage.
- `ShoeModel()` — ShoeModel — memuat + clone GLB, lalu menganimasikan pivot per frame sesuai varian:
- `CameraRig()` — CameraRig — geser kamera halus (z/y) mengikuti progress scroll untuk sensasi kedalaman.
- `HomeShoeScene()` — HomeShoeScene — wrapper Canvas untuk hero homepage. Memantau pointer global (kecuali

### resources/js/Components/Sketch/HomeV2Stage.jsx
RINGKASAN: Stage R3F homepage v2: barisan model sepatu 3D di lantai reflektif, dipilih lewat scroll/klik, dengan halo & pointer parallax.
KOMENTAR:
- `GLB_OVERRIDE()` — Override path GLB per slug model (mis. model katalog diganti file yang dioptimalkan).
- `glbFor()` — Tentukan path GLB final untuk sebuah model: override → field glb → fallback boot.
- `class ModelBoundary` — ModelBoundary — error boundary; bila GLB gagal dimuat, model itu dilewati (render null) tanpa menjatuhkan stage.
- `usePreparedModel()` — usePreparedModel — memuat GLB, clone scene, beri satu material seragam berwarna model,
- `Shoe()` — Shoe — satu model dalam barisan. Posisi/rotasi/skala/terang dianimasikan per frame
- `Halo()` — Halo — cincin dekoratif berputar/pudar di belakang model aktif plus ring tipis di lantai.
- `Floor()` — Floor — lantai reflektif (MeshReflectorMaterial) tempat model dipajang.
- `CameraRig()` — CameraRig — geser kamera halus mengikuti posisi pointer untuk efek parallax ringan.
- `Scene()` — Scene — barisan model yang digeser horizontal mengikuti progress scroll (nilai kontinu
- `HomeV2Stage()` — HomeV2Stage — Canvas utama homepage v2. Melacak pointer (kecuali reduced-motion), menjeda

### resources/js/Components/Sketch/LandingCanvas.jsx
RINGKASAN: Latar kanvas partikel gelombang (three.js murni) untuk hero landing, dengan parallax pointer & scroll dan auto-pause saat tersembunyi.
KOMENTAR:
- `LandingCanvas()` — LandingCanvas — memasang WebGL renderer ke elemen host, menggambar bidang titik (Points)

### resources/js/Components/Sketch/ReelCarousel.jsx
RINGKASAN: Carousel "film strip" coverflow untuk memilih model dasar; mendukung drag, roda, panah, dan peek galeri saat hover.
KOMENTAR:
- `ReelCard()` — ReelCard — satu kartu model dalam reel. Posisi 3D/opacity dikendalikan via CSS var --offset.
- `startPeek()` — Mulai siklus foto galeri (interval) sebagai peek; diabaikan bila bukan pointer halus.
- `stopPeek()` — Hentikan peek dan kembalikan tampilan ke foto pertama.
- `ReelCarousel()` — ReelCarousel — komponen reel lengkap: stage berisi kartu model, penanganan drag (pointer),
- `detach()` — Lepas listener pointermove/pointerup/pointercancel global dari drag yang sedang berjalan.
- `endDrag()` — Selesaikan drag: bila cukup jauh, picu langkah (onStep) ke arah yang sesuai.
- `handlePointerDown()` — Mulai drag dari tombol kiri; pasang listener move/up global untuk melacak geseran.
- `handleSelect()` — Pilih kartu; diabaikan sesaat setelah drag agar tidak memicu klik tak sengaja.
- `handleKeyDown()` — Navigasi reel via tombol panah kiri/kanan.

### resources/js/Components/Sketch/ReelStage.jsx
RINGKASAN: Stage WebGL sinematik untuk /sketch/custom: shader fullscreen yang memberi efek parallax, grade film, dan transisi dissolve antar model.
KOMENTAR:
- `StagePlane()` — StagePlane — quad fullscreen dengan shader: memparallaxkan foto aktif dari luminance+mask,
- `ReelStage()` — ReelStage — Canvas ortografis fullscreen yang merender StagePlane. Frameloop hanya jalan

### resources/js/Components/Sketch/Shoe3DStage.jsx
RINGKASAN: Stage preview produk: tampilkan model 3D interaktif bila GLB ada, jika tidak fallback ke photo-recolor; plus badge & toggle mode.
KOMENTAR:
- `Loading()` — Loading — overlay spinner dengan label untuk status memuat preview.
- `Shoe3DStage()` — Sinkronkan pilihan elemen Sketch (selectedMap: slug → index) ke store 3D.
- `Shoe3DStage()` — Shoe3DStage — menampilkan model 3D interaktif (R3F) bila GLB tersedia,

### resources/js/Components/Sketch/SketchLayout.jsx
RINGKASAN: Layout storefront Sketch: header + navigasi (desktop & drawer mobile), breadcrumb alur, footer, dan util format Rupiah.
KOMENTAR:
- `NAV()` — Daftar item navigasi utama storefront Sketch (path + label + ikon).
- `fmt()` — Format angka menjadi teks Rupiah (id-ID, tanpa desimal) untuk ditampilkan di UI.
- `ACTIVE_BY_PROP()` — Peta nama komponen halaman → href nav untuk menandai menu aktif sebagai fallback.
- `useActiveNavHref()` — Tentukan href nav aktif dari URL halaman saat ini (prefix match terhadap daftar NAV).
- `SketchBadge()` — SketchBadge — strip penanda halus "preview konsep" di atas header.
- `BrandMark()` — BrandMark — wordmark SHOESHOP.ID dengan sub-label (varian teks/gelap).
- `profileInitial()` — Ambil inisial untuk avatar dari nama/email user.
- `Header()` — Header — header storefront: toggle bahasa, logo, avatar/login, ikon keranjang, tombol menu,
- `FlowBreadcrumb()` — FlowBreadcrumb — jejak langkah alur pesanan (done/aktif/pending) dengan tautan per langkah.
- `Footer()` — Footer — footer storefront: brand, navigasi ringkas, tautan legal, dan kontak.
- `SketchLayout()` — SketchLayout — pembungkus halaman storefront: set <Head> title, skip-link aksesibilitas,

### resources/js/Components/Sketch/StudioScene.jsx
RINGKASAN: Intro scene gelap untuk /sketch/custom: dot field berparallax, reveal judul per baris, live clock, meta strip.
KOMENTAR:
- `useClock()` — useClock — jam live zona Asia/Jakarta (HH:MM:SS) yang update tiap detik.
- `StudioScene()` — StudioScene — section intro hero. Memicu reveal saat mount, menerapkan parallax pointer pada

### resources/js/Components/Sketch/useSyncShoeStore.js
RINGKASAN: Sinkronisasi pilihan elemen kustomisasi Sketch (selectedMap) ke store 3D (kategori + hex + harga).
KOMENTAR:
- `ELEMENT_TO_CATEGORY()` — Peta slug elemen Sketch → kategori kustomisasi store 3D.
- `useSyncShoeStore()` — useSyncShoeStore — inisialisasi store dari model, lalu dorong setiap elemen terpilih

### resources/js/app.jsx
RINGKASAN: Titik masuk frontend: pasang CSS global, render <App> ke #app, lalu mulai preloader kunjungan pertama.
KOMENTAR: -

### resources/js/bootstrap.js
RINGKASAN: Konfigurasi awal Axios global (header SPA, kredensial, dan XSRF token otomatis).
KOMENTAR: -

### resources/js/lib/api.js
RINGKASAN: Helper fetch untuk SPA statis: CSRF dari meta tag, retry 419, kirim form/JSON ke backend Laravel, dan normalisasi error.
KOMENTAR:
- `csrfToken()` — Baca token CSRF aktif dari meta tag halaman.
- `setCsrfToken()` — Perbarui token CSRF di meta tag setelah refresh.
- `refreshCsrfToken()` — Ambil token baru untuk sesi yang masih hidup (mis. setelah login/sesi kedaluwarsa).
- `fetchWithCsrf()` — Kirim request; kalau token CSRF basi (419) ambil token baru lalu coba sekali lagi.
- `isServerMode()` — True ketika SPA dilayani Laravel (ada meta CSRF), bukan static hosting murni.
- `toFormData()` — Ubah objek (termasuk nested/File) menjadi FormData yang dipahami Laravel.
- `submitForm()` — Kirim form ke Laravel. Redirect sukses diikuti fetch sehingga kita bisa
- `jsonHeaders()` — Susun header request JSON standar (Accept, X-Requested-With, CSRF, dan Content-Type bila ada body).
- `toFieldErrors()` — Ubah body berisi `errors` Laravel menjadi map field → pesan (satu pesan per field).
- `submitJson()` — Kirim payload sebagai JSON via fetchJson (POST default).

### resources/js/lib/i18n.jsx
RINGKASAN: Sistem i18n ringan: kamus terjemahan id/en, penyimpanan bahasa di localStorage, dan hook useLanguage.
KOMENTAR:
- `translations()` — Kamus terjemahan UI untuk bahasa Indonesia dan Inggris.
- `getLanguage()` — Baca bahasa tersimpan (localStorage); default 'id', SSR → 'id'.
- `setLanguage()` — Simpan bahasa (localStorage) lalu beri tahu semua subscriber useLanguage.
- `useLanguage()` — useLanguage — hook bahasa aktif. Berlangganan perubahan global agar semua komponen
- `text()` — Ubah teks multi-baris menjadi array <span> dengan <br> tiap baris baru.

### resources/js/lib/labels.js
RINGKASAN: Peta label berbahasa Indonesia untuk status pembayaran, tipe pembayaran, dan status pesanan.
KOMENTAR:
- `PAYMENT_STATUS()` — Label status pembayaran (pending, dp_paid, paid, dst).
- `PAYMENT_TYPE()` — Label tipe pembayaran (dp / settlement).
- `ORDER_STATUS()` — Label status pesanan (awaiting_payment, production, shipped, dst).
- `paymentStatusLabel()` — Terjemahkan status pembayaran ke label; fallback ke nilai mentah atau '-'.
- `paymentTypeLabel()` — Terjemahkan tipe pembayaran ke label.
- `orderStatusLabel()` — Terjemahkan status pesanan ke label.

### resources/js/lib/preloader.js
RINGKASAN: Kendali preloader kunjungan pertama: progres & kapan halaman nyata ditampilkan (chunk + fonts + gambar + hero 3D).
KOMENTAR:
- `sleep()` — Promise yang resolve setelah ms milidetik (pembungkus setTimeout).
- `waitForPageMount()` — Tunggu sampai React selesai mount (container #app berisi & loader page hilang), dengan timeout.
- `waitForWindowLoad()` — Tunggu event window 'load' (style/script selesai) atau langsung bila dokumen sudah complete.
- `waitForFonts()` — Tunggu document.fonts.ready (webfonts), atau resolve segera bila API tak tersedia.
- `waitForEagerImages()` — Tunggu semua <img> eager termuat (atau error/timeout) agar tidak ada pop-in setelah reveal.
- `waitForHero()` — Tunggu model hero 3D siap (event shoesshop:hero-ready) bila halaman memakainya; resolve segera jika tidak.
- `initPreloader()` — initPreloader — jadikan elemen #boot-preloader aktif satu kali. Menggerakkan progres bertahap,

### resources/js/lib/usePageParallax.js
RINGKASAN: Koreografi scroll storefront berbasis GSAP ScrollTrigger: elemen data-drift, baris galeri, pin section, dan rail horizontal.
KOMENTAR:
- `loadGsap()` — Muat GSAP + ScrollTrigger secara dinamis (lazy) dan daftarkan plugin.
- `usePageParallax()` — usePageParallax — pasang efek scroll pada halaman storefront (drift, baris galeri horizontal,
- `useHorizontalRail()` — useHorizontalRail — geser track galeri secara horizontal (dari kanan ke kiri) dikaitkan dengan

### resources/js/lib/useQueryState.js
RINGKASAN: Hook state yang disinkronkan dengan query string URL (persist filter/pencarian, dukung back/forward).
KOMENTAR:
- `readParam()` — Baca satu parameter query dari URL; kembalikan fallback bila tidak ada (SSR → fallback).
- `useQueryState()` — State yang disimpan di query string.

### resources/js/static/App.jsx
RINGKASAN: Root SPA statis: memetakan path URL → komponen halaman (lazy), merender via StaticRouter, dan re-render saat navigasi.
KOMENTAR:
- `expedisi()` — Daftar opsi ekspedisi statis untuk halaman checkout demo.
- `PageLoader()` — Fallback Suspense: layar loader brand saat chunk halaman dimuat.
- `NotFound()` — Halaman 404 sederhana untuk path yang tidak dikenal.
- `resolvePage()` — resolvePage — ubah pathname menjadi [nama komponen, elemen halaman]. Menangani route statis,
- `App()` — App — komponen akar SPA. Menyimpan lokasi aktif, berlangganan popstate & event

### resources/js/static/catalog.js
RINGKASAN: resources/js/static/catalog.js
KOMENTAR:
- `MODELS()` — Daftar model sepatu dari katalog.
- `ELEMENTS()` — Daftar elemen kustomisasi (kulit, tali, eyelet, dst) beserta pilihan default-nya.
- `MODEL_ELEMENTS()` — Peta slug model → elemen kustom yang tersedia untuk model tersebut.
- `SIZE_CHART()` — Tabel panduan ukuran (size chart).
- `findModel()` — Cari model berdasarkan slug katalog atau previewSlug; null bila tidak ditemukan.
- `getModel()` — Ambil model berdasarkan slug, fallback ke model pertama.
- `getProduct()` — Ambil detail produk (model + highlights, sizes, lead_time) untuk halaman detail; null bila tak ada.
- `PRESETS()` — Daftar preset produk (model + tiga varian preset dengan harga berbeda) untuk halaman shop.
- `CATEGORY_LABELS()` — Peta label kategori kustomisasi untuk ditampilkan di panel configurator.
- `getConfiguratorData()` — Props untuk halaman Product/Show (configurator 3D) dari katalog JSON.

### resources/js/static/inertia.jsx
RINGKASAN: Adaptor "Inertia-like" untuk SPA statis: router, Link, Head, usePage, useForm, dan navigasi tanpa reload penuh.
KOMENTAR:
- `go()` — Navigasi internal: ubah URL via history.pushState + event popstate (SPA), atau pindah halaman
- `followRedirect()` — Ikuti redirect respons fetch (redirected) dengan navigasi SPA.
- `hasErrors()` — True bila map error validasi tidak kosong.
- `Link()` — Link — pembungkus <a> yang mencegat klik tautan internal dan mengarahkannya ke navigasi SPA.
- `Head()` — Head — set document.title dari prop title dan portal-kan children ke <head>.
- `usePage()` — usePage — beri akses { url, component, props } halaman aktif dari konteks router.
- `useForm()` — useForm — state form dengan submit ke backend Laravel (mode server) atau simulasi lokal.
- `serverRequest()` — serverRequest — kirim request HTTP ke backend: POST via form (multipart) dan PATCH/DELETE via JSON.
- `router()` — router — objek request (post/patch/delete) serupa Inertia. Di mode server dikirim ke backend;
- `StaticRouter()` — StaticRouter — penyedia konteks router untuk SPA statis: lacak URL aktif, ambil user (auth) saat

### resources/js/static/store.js
RINGKASAN: Store keranjang & pesanan berbasis localStorage untuk SPA statis (fallback tanpa backend Laravel).
KOMENTAR:
- `read()` — Baca JSON dari localStorage (fallback array kosong bila korup/kosong).
- `write()` — Simpan data ke localStorage dan panaskan event perubahan.
- `cartSubtotal()` — Total subtotal keranjang (jumlah unit_total × qty).
- `updateCart()` — Ubah kuantitas satu item keranjang (dibatasi 1..10).
- `removeCart()` — Hapus satu item keranjang berdasarkan id.
- `addCartItem()` — Tambah item ke keranjang (preset atau custom). Untuk custom, hitung add_ons dari pilihan elemen
- `getOrders()` — Daftar semua pesanan tersimpan (terbaru lebih dulu).
- `buildTracking()` — Bangun data pelacakan produksi untuk sebuah pesanan: stage aktif, label, waktu update,
- `createOrder()` — Buat pesanan dari isi keranjang (inv-number berbasis waktu), hitung total + DP 50%, isi tahapan

---

## 5. resources/js/Pages

_Halaman-halaman Inertia: storefront Sketch, admin, auth, product_

### resources/js/Pages/Admin/Orders.jsx
RINGKASAN: Halaman admin Pesanan & Pengiriman: kelola tahap produksi, pembayaran (DP/pelunasan), data pengiriman, status, dan riwayat pelacakan tiap order.
KOMENTAR:
- `StageTag()` — Tag badge berwarna untuk satu tahap pengiriman order.
- `Notice()` — Panel notifikasi ringkas (sukses/gagal).
- `Field()` — Wrapper field form: label + kontrol + pesan error validasi.
- `useSubmit()` — Submit JSON ke endpoint admin; error validasi 422 dipetakan ke field.
- `useSubmit()` — Custom hook untuk submit JSON ke endpoint admin.
- `ShipmentForm()` — Form data pengiriman: pilih kurir, layanan, nomor resi, dan biaya kirim.
- `StatusForm()` — Form pencatatan status & riwayat pelacakan sebuah pengiriman.
- `StageForm()` — Form update tahap produksi order.
- `PaymentPanel()` — Panel pembayaran: tampilkan DP, sisa, dan tombol tandai lunas (DP/pelunasan).
- `OrderCard()` — Kartu ringkas satu order yang bisa dibentangkan untuk dikelola.
- `AdminOrders()` — Halaman admin Pesanan & Pengiriman.

### resources/js/Pages/Admin/Products.jsx
RINGKASAN: Halaman admin Produk: daftar produk dengan pencarian & paginasi, plus form tambah/edit/hapus produk (termasuk path model GLB).
KOMENTAR:
- `Notice()` — Panel notifikasi ringkas (sukses/gagal).
- `Products()` — Halaman admin Produk.

### resources/js/Pages/Auth/ForgotPassword.jsx
RINGKASAN: Halaman lupa kata sandi: kirim email berisi tautan reset kata sandi ke akun terdaftar.
KOMENTAR:
- `ForgotPassword()` — Halaman lupa kata sandi: form minta tautan reset via email.

### resources/js/Pages/Auth/Login.jsx
RINGKASAN: Halaman masuk akun: form email & kata sandi, opsi 'ingat saya', lalu redirect setelah login sukses.
KOMENTAR:
- `Login()` — Halaman masuk akun.

### resources/js/Pages/Auth/Register.jsx
RINGKASAN: Halaman pendaftaran akun baru: nama, email, dan kata sandi dengan konfirmasi.
KOMENTAR:
- `Register()` — Halaman pendaftaran akun baru.

### resources/js/Pages/Auth/ResetPassword.jsx
RINGKASAN: Halaman reset kata sandi: mengisi kata sandi baru memakai token dari tautan email.
KOMENTAR:
- `ResetPassword()` — Halaman reset kata sandi memakai token dari tautan email.

### resources/js/Pages/Auth/VerifyEmail.jsx
RINGKASAN: Halaman verifikasi email: memberi tahu tautan verifikasi dan tombol kirim ulang.
KOMENTAR:
- `VerifyEmail()` — Halaman verifikasi email dengan tombol kirim ulang tautan.

### resources/js/Pages/Product/Index.jsx
RINGKASAN: Halaman katalog produk: grid model sepatu dengan pencarian nama dan tautan ke detail/kustomisasi.
KOMENTAR:
- `ProductIndex()` — Halaman katalog produk dengan pencarian nama model.

### resources/js/Pages/Product/Show.jsx
RINGKASAN: Halaman detail produk 3D: memuat ShoeConfigurator (React Three Fiber) untuk memutar & mengustomisasi sepatu secara real-time.
KOMENTAR:
- `ProductShow()` — Halaman detail produk dengan konfigurator 3D interaktif.

### resources/js/Pages/Sketch/Cart.jsx
RINGKASAN: Halaman keranjang: daftar item, ubah jumlah/hapus, ringkasan harga, dan estimasi DP sebelum checkout.
KOMENTAR:
- `Cart()` — Halaman keranjang belanja (langkah 5 dari 6).

### resources/js/Pages/Sketch/Checkout.jsx
RINGKASAN: Halaman checkout (langkah 6 dari 6): form alamat, hitung ongkir dinamis, pilih metode pembayaran DP, dan submit pesanan.
KOMENTAR:
- `Checkout()` — Halaman checkout: alamat, ekspedisi, dan pembayaran DP 50%.

### resources/js/Pages/Sketch/ChooseModel.jsx
RINGKASAN: Halaman pemilihan base model (langkah 1 dari 6): reel sinematik + filter gaya untuk memilih siluet yang akan dikustomisasi.
KOMENTAR:
- `GooDefs()` — Definisi filter SVG 'gooey' untuk efek judul cair (dekoratif).
- `ChooseModel()` — Halaman pilih model (langkah 1 dari 6).

### resources/js/Pages/Sketch/Customizer.jsx
RINGKASAN: Halaman studio kustomisasi 3D (langkah 2 dari 6): pilih material/aksesori per elemen dengan preview 3D real-time dan harga dinamis.
KOMENTAR:
- `OptionRow()` — Satu baris opsi kustomisasi (warna, nama, dan harga tambahan).
- `Customizer()` — Halaman studio kustomisasi 3D (langkah 2 dari 6).

### resources/js/Pages/Sketch/CustomizerPreview.jsx
RINGKASAN: Halaman review konfigurasi custom (langkah 3 dari 6): ringkasan pilihan, preview 3D final, dan total harga sebelum pilih ukuran.
KOMENTAR:
- `CustomizerPreview()` — Halaman review konfigurasi custom (langkah 3 dari 6).

### resources/js/Pages/Sketch/Home.jsx
RINGKASAN: Landing page utama (versi 1): hero journey scroll + stage 3D, galeri, proses pembuatan, rail koleksi, best seller, dan newsletter.
KOMENTAR:
- `useJourneyProgress()` — Hook progres 'journey' hero: memetakan posisi scroll ke banyak CSS variable
- `canRenderWebGL()` — Cek dukungan WebGL untuk memutuskan boleh/tidaknya render scene 3D.
- `useScene3D()` — Hook penentu kelayakan scene 3D (desktop, bukan reduced-motion, tanpa save-data, WebGL tersedia).
- `useHome3D()` — Aktifkan scene 3D hero (menyetel flag & event khusus hero).
- `useStory3D()` — Aktifkan scene 3D untuk section proses (tanpa flag/event global).
- `ShoeMark()` — Ikon sepatu SVG dekoratif untuk section penutup.
- `useSectionReveal()` — Hook reveal per-section: menandai elemen [data-reveal] saat masuk viewport.
- `HeroJourney()` — Hero 'journey' scroll-driven: teks hero memudar, cerita muncul, stage 3D mengikuti progres.
- `ParallaxImage()` — Gambar dengan lapisan parallax ringan (dipakai di beberapa section).
- `ProductCard()` — Kartu produk dengan parallax, galeri foto (prev/next), dan badge opsional.
- `CollectionRail()` — Rail koleksi horizontal yang digerakkan scroll (sticky).
- `TaglineReveal()` — Tagline yang muncul kata-per-kata saat masuk viewport.
- `Newsletter()` — Form newsletter dengan validasi email, honeypot anti-bot, dan feedback status.
- `FromMaterialToPair()` — Section proses 'material ke sepatu': langkah berubah mengikuti scroll, dengan stage 3D/gambar.
- `BestSellers()` — Section best seller: menampilkan model unggulan dengan kartu produk.
- `ShoeGallery()` — Galeri foto multi-baris dengan gerak horizontal berlawanan arah saat scroll.
- `Home()` — Landing page utama (versi 1).

### resources/js/Pages/Sketch/HomeV2.jsx
RINGKASAN: Landing page alternatif (versi 2): stage 3D sinematik scroll-driven untuk memilih siluet, plus section craft, koleksi, dan FAQ.
KOMENTAR:
- `useScene3D()` — Hook penentu kelayakan render scene 3D (desktop, reduced-motion, save-data, WebGL).
- `ProofBand()` — Pita 'proof' berisi klaim kualitas yang berulang (dekoratif).
- `CraftSection()` — Section craft: tiga detail konstruksi (upper, welt, sole) berselang-seling.
- `CollectionGrid()` — Grid koleksi seluruh model dengan tautan detail/kustom.
- `FaqSection()` — Section FAQ berbasis <details> untuk pertanyaan umum.
- `HomeV2()` — Landing page alternatif (versi 2) dengan stage 3D scroll-driven.

### resources/js/Pages/Sketch/Legal.jsx
RINGKASAN: Halaman dokumen legal publik: Syarat & Ketentuan, Kebijakan Privasi, dan Retur & Garansi (dipilih via prop `kind`).
KOMENTAR:
- `Section()` — Render satu bagian dokumen legal (judul bernomor + paragraf/daftar).
- `Legal()` — Halaman dokumen legal; memilih konten berdasarkan `kind`.

### resources/js/Pages/Sketch/OrderDashboard.jsx
RINGKASAN: Dashboard pesanan pelanggan: timeline produksi, status pengiriman, tagihan & pelunasan, serta aksi bayar/batal/simulasi demo.
KOMENTAR:
- `StatusBadge()` — Badge status satu langkah timeline (selesai / aktif / menunggu).
- `ShipmentPanel()` — Timeline pengiriman dari event provider / input manual.
- `ShipmentPanel()` — Panel pengiriman: ekspedisi, resi, tautan lacak, dan riwayat perjalanan.
- `OrderDashboard()` — Dashboard pesanan pelanggan.

### resources/js/Pages/Sketch/OurStory.jsx
RINGKASAN: Halaman cerita merek: filosofi, lokasi workshop, dan penjelasan konstruksi Goodyear Welt dengan visual parallax.
KOMENTAR:
- `OurStory()` — Halaman Our Story / Craftsmanship.

### resources/js/Pages/Sketch/ProductDetail.jsx
RINGKASAN: Halaman detail produk preset: galeri foto, pilih warna & ukuran, lalu tambah ke keranjang atau masuk ke studio custom.
KOMENTAR:
- `ProductDetail()` — Halaman detail produk preset dengan galeri, varian, dan ukuran.

### resources/js/Pages/Sketch/Profile.jsx
RINGKASAN: Halaman pengaturan akun: kelola foto profil, biodata, ukuran kaki, kata sandi, dan alamat pengiriman (tambah/edit/hapus/utama).
KOMENTAR:
- `makeField()` — Factory pembuat komponen field form (input/select/textarea) dengan label & error.
- `PanelHead()` — Header panel: judul, subjudul, dan aksi opsional.
- `Profile()` — Halaman pengaturan akun dengan tab Profil/Ukuran/Keamanan/Alamat.

### resources/js/Pages/Sketch/Shop.jsx
RINGKASAN: Halaman koleksi preset: grid produk dengan filter kategori, urutan harga, dan pemilih varian warna.
KOMENTAR:
- `ProductCard()` — Kartu produk koleksi dengan pemilih varian warna.
- `Shop()` — Halaman koleksi preset dengan filter kategori & urutan harga.

### resources/js/Pages/Sketch/Sizing.jsx
RINGKASAN: Halaman panduan ukuran (langkah 4 dari 6): input ukuran kaki, upload foto outline, size chart, lalu masukkan varian custom ke keranjang.
KOMENTAR:
- `Sizing()` — Halaman pilih ukuran (langkah 4 dari 6).

---

## 6. config + database + resources/views

_Konfigurasi Laravel, migration/seeder, template Blade_

### config/app.php
RINGKASAN: Konfigurasi inti aplikasi: identitas, environment, key enkripsi, service provider, dan alias facade.
KOMENTAR: -

### config/auth.php
RINGKASAN: Pengaturan autentikasi: guard default, provider user, dan mekanisme reset password.
KOMENTAR: -

### config/database.php
RINGKASAN: Definisi koneksi database (sqlite/mysql), tabel migrasi, dan koneksi Redis.
KOMENTAR: -

### config/inertia.php
RINGKASAN: Konfigurasi Inertia: middleware, lokasi halaman frontend, SSR, dan perilaku saat testing.
KOMENTAR: -

### config/payment.php
RINGKASAN: Konfigurasi pembayaran: gateway default, nominal DP, masa berlaku, mode demo, dan Midtrans.
KOMENTAR: -

### config/security.php
RINGKASAN: Pengaturan keamanan: paksa HTTPS, trusted proxy, dan kebijakan Content Security Policy.
KOMENTAR: -

### config/services.php
RINGKASAN: Kredensial dan pengaturan layanan pihak ketiga (contoh: Fonnte untuk WhatsApp).
KOMENTAR: -

### config/shipping.php
RINGKASAN: Konfigurasi pengiriman: provider tracking, kurir, tarif, asal kirim, dan sinkronisasi status.
KOMENTAR: -

### config/shop.php
RINGKASAN: Aturan operasional toko: batas pesanan aktif, kapasitas produksi harian, dan verifikasi email.
KOMENTAR: -

### database/migrations/2026_09_26_000001_create_products_and_customization_tables.php
RINGKASAN: Membuat tabel products (katalog sepatu) dan customization_options (opsi kustomisasi per produk).
KOMENTAR:
- `Migrasi pembuatan tabel katalog produk dan opsi ` — Migrasi pembuatan tabel katalog produk dan opsi kustomisasinya.
- `up()` — Membuat tabel products dan customization_options beserta index-nya.
- `down()` — Menghapus tabel customization_options lalu products.

### database/migrations/2026_10_16_071150_create_users_table.php
RINGKASAN: Membuat tabel users untuk akun pengguna (nama, email, password, verifikasi).
KOMENTAR:
- `Migrasi pembuatan tabel akun pengguna.` — Migrasi pembuatan tabel akun pengguna.
- `up()` — Membuat tabel users dengan identitas, email unik, dan token remember.
- `down()` — Menghapus tabel users.

### database/migrations/2026_10_16_071151_create_orders_and_order_items_tables.php
RINGKASAN: Membuat tabel orders (pesanan) dan order_items (rincian item pesanan).
KOMENTAR:
- `Migrasi pembuatan tabel pesanan dan rincian item` — Migrasi pembuatan tabel pesanan dan rincian itemnya.
- `up()` — Membuat tabel orders (header pesanan) dan order_items (item per pesanan).
- `down()` — Menghapus tabel order_items lalu orders.

### database/migrations/2026_11_04_000001_add_fit_data_to_order_items.php
RINGKASAN: Menambah kolom design_signature pada order_items sebagai penanda desain.
KOMENTAR:
- `Migrasi penambahan kolom penanda desain pada ite` — Migrasi penambahan kolom penanda desain pada item pesanan.
- `up()` — Menambah kolom design_signature berindeks pada order_items.
- `down()` — Menghapus kolom design_signature dari order_items.

### database/migrations/2026_11_04_000002_create_designs_table.php
RINGKASAN: Membuat tabel designs (katalog desain unik) dan menautkannya ke order_items via design_id.
KOMENTAR:
- `Migrasi pembuatan tabel desain dan relasinya ke ` — Migrasi pembuatan tabel desain dan relasinya ke item pesanan.
- `up()` — Membuat tabel designs lalu menambah foreign key design_id di order_items.
- `down()` — Menghapus kolom design_id di order_items lalu menghapus tabel designs.

### database/migrations/2026_11_15_000001_create_order_shipments_and_tracking_events.php
RINGKASAN: Menambah kolom tahap produksi di orders serta membuat tabel order_shipments dan order_tracking_events.
KOMENTAR:
- `Migrasi pengiriman pesanan` — Migrasi pengiriman pesanan: tahap produksi, kiriman, dan riwayat tracking.
- `up()` — Menambah kolom produksi di orders, lalu membuat tabel order_shipments dan order_tracking_events.
- `down()` — Menghapus tabel tracking lalu kiriman, dan kolom produksi pada orders.

### database/migrations/2026_11_15_000002_add_is_admin_to_users.php
RINGKASAN: Menambah kolom is_admin pada tabel users sebagai penanda akun admin.
KOMENTAR:
- `Migrasi penambahan flag admin pada akun pengguna` — Migrasi penambahan flag admin pada akun pengguna.
- `up()` — Menambah kolom is_admin (default false) pada tabel users.
- `down()` — Menghapus kolom is_admin dari tabel users.

### database/migrations/2026_11_17_000001_create_order_counters_table.php
RINGKASAN: Membuat tabel order_counters untuk penomoran pesanan harian (per tanggal).
KOMENTAR:
- `Migrasi pembuatan tabel counter nomor pesanan ha` — Migrasi pembuatan tabel counter nomor pesanan harian.
- `up()` — Membuat tabel order_counters dengan date sebagai primary key.
- `down()` — Menghapus tabel order_counters.

### database/migrations/2026_11_17_000002_add_payment_and_shipping_fields_to_orders_table.php
RINGKASAN: Menambah kolom pengiriman & pembayaran pada orders (kurir, layanan, ETD, provider, DP, lunas, kedaluwarsa).
KOMENTAR:
- `Migrasi penambahan kolom detail pengiriman dan p` — Migrasi penambahan kolom detail pengiriman dan pembayaran pada pesanan.
- `up()` — Menambah kolom pengiriman & pembayaran serta index status pembayaran pada orders.
- `down()` — Menghapus kolom pengiriman & pembayaran yang ditambahkan pada orders.

### database/migrations/2026_11_17_000003_create_payments_table.php
RINGKASAN: Membuat tabel payments untuk transaksi DP/pelunasan per pesanan.
KOMENTAR:
- `Migrasi pembuatan tabel pembayaran per pesanan.` — Migrasi pembuatan tabel pembayaran per pesanan.
- `up()` — Membuat tabel payments beserta index gabungan untuk query status per pesanan.
- `down()` — Menghapus tabel payments.

### database/migrations/2026_11_17_000004_add_fit_snapshot_to_order_items_table.php
RINGKASAN: Menambah kolom fit, foot_photo_path, dan fit_notes pada order_items (data ukuran kaki).
KOMENTAR:
- `Migrasi penambahan data ukuran kaki pada item pe` — Migrasi penambahan data ukuran kaki pada item pesanan.
- `up()` — Menambah kolom fit, foot_photo_path, dan fit_notes pada order_items.
- `down()` — Menghapus kolom fit, foot_photo_path, dan fit_notes dari order_items.

### database/migrations/2026_11_17_000005_add_weight_to_products_table.php
RINGKASAN: Menambah kolom weight_grams pada products untuk perhitungan ongkir.
KOMENTAR:
- `Migrasi penambahan berat produk untuk kalkulasi ` — Migrasi penambahan berat produk untuk kalkulasi pengiriman.
- `up()` — Menambah kolom weight_grams (default 1200) pada tabel products.
- `down()` — Menghapus kolom weight_grams dari tabel products.

### database/migrations/2026_11_17_000006_create_newsletter_subscribers_table.php
RINGKASAN: Membuat tabel newsletter_subscribers untuk pendaftar newsletter.
KOMENTAR:
- `Migrasi pembuatan tabel pelanggan newsletter.` — Migrasi pembuatan tabel pelanggan newsletter.
- `up()` — Membuat tabel newsletter_subscribers dengan email unik dan info pendaftar.
- `down()` — Menghapus tabel newsletter_subscribers.

### database/migrations/2026_11_17_000007_create_password_reset_tokens_table.php
RINGKASAN: Membuat tabel password_reset_tokens untuk token reset password per email.
KOMENTAR:
- `Migrasi pembuatan tabel token reset password.` — Migrasi pembuatan tabel token reset password.
- `up()` — Membuat tabel password_reset_tokens dengan email sebagai primary key.
- `down()` — Menghapus tabel password_reset_tokens.

### database/migrations/2026_11_17_000008_create_jobs_tables.php
RINGKASAN: Membuat tabel antrian jobs, job_batches, dan failed_jobs untuk queue.
KOMENTAR:
- `Migrasi pembuatan struktur tabel untuk sistem an` — Migrasi pembuatan struktur tabel untuk sistem antrian (queue).
- `up()` — Membuat tabel jobs, job_batches, dan failed_jobs.
- `down()` — Menghapus tabel failed_jobs, job_batches, dan jobs.

### database/migrations/2026_11_17_000009_create_sessions_table.php
RINGKASAN: Membuat tabel sessions untuk penyimpanan sesi pengguna di database.
KOMENTAR:
- `Migrasi pembuatan tabel sesi pengguna.` — Migrasi pembuatan tabel sesi pengguna.
- `up()` — Membuat tabel sessions untuk menyimpan payload sesi per id.
- `down()` — Menghapus tabel sessions.

### database/migrations/2026_11_20_000001_add_cancellation_to_orders_table.php
RINGKASAN: Menambah kolom cancelled_at dan cancel_reason pada orders untuk pembatalan.
KOMENTAR:
- `Migrasi penambahan kolom pembatalan pada pesanan` — Migrasi penambahan kolom pembatalan pada pesanan.
- `up()` — Menambah kolom cancelled_at dan cancel_reason pada orders.
- `down()` — Menghapus kolom cancelled_at dan cancel_reason dari orders.

### database/migrations/2026_11_20_000002_add_phone_and_addresses.php
RINGKASAN: Menambah kolom phone di users serta membuat tabel addresses (alamat pengiriman).
KOMENTAR:
- `Migrasi kontak & alamat` — Migrasi kontak & alamat: telepon user dan tabel alamat pengiriman.
- `up()` — Menambah kolom phone pada users lalu membuat tabel alamat addresses.
- `down()` — Menghapus tabel addresses lalu menghapus kolom phone dari users.

### database/migrations/2026_11_26_000001_add_biodata_and_foot_measurements_to_users_table.php
RINGKASAN: Menambah kolom biodata dan ukuran kaki pada users (tanggal lahir, gender, tinggi, berat, ukuran kaki).
KOMENTAR:
- `Migrasi penambahan biodata dan data ukuran kaki ` — Migrasi penambahan biodata dan data ukuran kaki pada akun pengguna.
- `up()` — Menambah kolom biodata (tgl lahir, gender, tinggi, berat) dan ukuran kaki pada users.
- `down()` — Menghapus kolom biodata dan ukuran kaki yang ditambahkan pada users.

### database/migrations/2026_11_26_000002_add_avatar_to_users_table.php
RINGKASAN: Menambah kolom avatar_path pada users untuk menyimpan path foto profil.
KOMENTAR:
- `Migrasi penambahan kolom avatar pada akun penggu` — Migrasi penambahan kolom avatar pada akun pengguna.
- `up()` — Menambah kolom avatar_path (nullable) pada tabel users.
- `down()` — Menghapus kolom avatar_path dari tabel users.

### database/seeders/DatabaseSeeder.php
RINGKASAN: Seeder utama: menjalankan seeder lain sesuai urutan (saat ini: ProductSeeder).
KOMENTAR:
- `class DatabaseSeeder` — Entry point pemanggilan semua seeder database.
- `run()` — Memanggil seeder turunan yang mengisi data awal.

### database/seeders/ProductSeeder.php
RINGKASAN: Seeder katalog: mengisi produk (updateOrCreate) dari katalog SketchCatalog dan menambah opsi kustomisasi.
KOMENTAR:
- `class ProductSeeder` — Mengisi data produk beserta opsi kustomisasi per kategori.
- `run()` — Membuat/membarui produk, menyinkronkan katalog SPA, lalu mengisi opsi kustomisasi.

### resources/views/app.blade.php
RINGKASAN: resources/views/app.blade.php: layout root Inertia - kerangka HTML, meta SEO, font, gaya global, dan preloader boot aplikasi.
KOMENTAR:
- `seksi` — Blok boot-preloader: layar pemuatan awal yang tampil sebelum aplikasi JS siap.

### resources/views/emails/order.blade.php
RINGKASAN: resources/views/emails/order.blade.php: template email notifikasi pesanan (berbasis tabel, ramah klien email) - heading, ringkasan pesanan, dan tombol CTA.
KOMENTAR:
- `seksi` — Ringkasan pesanan: nomor pesanan, total, DP, dan status pembayaran.
- `seksi` — Tombol CTA menuju halaman pesanan (hanya tampil bila actionUrl tersedia).

### resources/views/invoices/order.blade.php
RINGKASAN: resources/views/invoices/order.blade.php: template invoice pesanan (HTML siap cetak/PDF) - data penagihan, pengiriman, rincian item, total, dan riwayat pembayaran.
KOMENTAR:
- `seksi` — Tombol aksi: kembali ke daftar pesanan dan cetak/simpan sebagai PDF.
- `seksi` — Daftar item pesanan: nama, ukuran, kuantitas, harga satuan, dan subtotal.
- `seksi` — Ringkasan total: subtotal, ongkir, total, DP, terbayar, dan sisa tagihan.
- `seksi` — Riwayat pembayaran (DP/pelunasan) bila ada.
- `seksi` — Catatan tambahan dari pesanan (bila ada).

### resources/views/payments/demo.blade.php
RINGKASAN: resources/views/payments/demo.blade.php: halaman simulasi pembayaran (mode demo) - meniru Midtrans Snap dengan nomor VA/QRIS palsu dan tombol simulasi berhasil/gagal.
KOMENTAR:
- `seksi` — Peringatan bahwa ini bukan transaksi nyata (hanya untuk presentasi).
- `seksi` — Pembayaran Virtual Account: daftar nomor VA per bank + tombol salin.
- `seksi` — Pembayaran QRIS: kode QR simulasi + detail merchant & nominal.
- `seksi` — Simulasi pembayaran: tombol untuk menandai pembayaran berhasil atau gagal.
- `seksi` — Script klien: salin nomor VA ke clipboard dan hitung mundur kedaluwarsa.

### resources/views/sitemap.blade.php
RINGKASAN: resources/views/sitemap.blade.php: template sitemap.xml - menghasilkan daftar URL (loc + changefreq) untuk mesin pencari.
KOMENTAR:
- `seksi` — Daftar URL: setiap $path menjadi entri <url>; beranda diberi changefreq mingguan.

---

## 7. tests + resources/css

_Test PHPUnit & E2E Playwright, serta stylesheet CSS_

### resources/css/app.css
RINGKASAN: File: resources/css/app.css Ringkasan: Stylesheet global aplikasi: override AdminLTE industrial, design system storefront (Hybrid Mood), komponen atelier, halaman akun, header/footer, katalog, dan PDP.
KOMENTAR:
- `TAILWIND DIRECTIVES` — TAILWIND DIRECTIVES
- `INDUSTRIAL ADMINLTE BASE OVERRIDES` — INDUSTRIAL ADMINLTE BASE OVERRIDES
- `Small helpers that complement AdminLTE class names` — Small helpers that complement AdminLTE class names
- `Scrollbar (match industrial dark look)` — Scrollbar (match industrial dark look)
- `Price formatting helpers (use in JS too)` — Price formatting helpers (use in JS too)
- `Lazy route loader (Suspense fallback)` — Lazy route loader (Suspense fallback)
- `SHOE CONFIGURATOR STYLES` — SHOE CONFIGURATOR STYLES
- `Swatches & option cards` — Swatches & option cards
- `Price breakdown` — Price breakdown
- `Buttons` — Buttons
- `Text colour utilities missing from AdminLTE` — Text colour utilities missing from AdminLTE
- `HYBRID MOOD DESIGN SYSTEM` — HYBRID MOOD DESIGN SYSTEM A. Modern Industrial Minimalist  (Midnight Navy / Slate / Brass / Ivory) B. Warm Heritage Classic         (Saddle Brown / Cognac / Antique Gold) C. Urban Street Craft            (Charcoal / Rust Orange / Teal)
- `Buttons` — Buttons
- `Surfaces` — Surfaces
- `Parallax primitives` — Parallax primitives
- `Reveal on scroll` — Reveal on scroll
- `Marquee` — Marquee
- `Misc` — Misc
- `Sketch layout chrome` — Sketch layout chrome
- `Configurator (3D) inside dark canvas` — Configurator (3D) inside dark canvas
- `ATELIER UI / STOREFRONT COMPONENTS` — ATELIER UI / STOREFRONT COMPONENTS
- `Carousel katalog (swipeable)` — Carousel katalog (swipeable)
- `SHOESHOP.ID storefront: mirrors the warm editorial language of the landing page.` — SHOESHOP.ID storefront: mirrors the warm editorial language of the landing page.
- `Keep the navigation stable before it switches to the mobile menu.` — Keep the navigation stable before it switches to the mobile menu.
- `Shared page header matches the landing-page navigation exactly.` — Shared page header matches the landing-page navigation exactly.
- `3D Custom is a focused studio workspace, not an editorial image crop.` — 3D Custom is a focused studio workspace, not an editorial image crop.
- `Final heritage editorial tokens: keep internal flows visually continuous with Home.` — Final heritage editorial tokens: keep internal flows visually continuous with Home.
- `MARQUEE BAND, WORKSHOP & SECTION PRIMITIVES` — MARQUEE BAND, WORKSHOP & SECTION PRIMITIVES
- `Pure-white storefront canvas.` — Pure-white storefront canvas.
- `Reveal gallery controls on card hover, matching the reference interaction.` — Reveal gallery controls on card hover, matching the reference interaction.
- `EDITORIAL RESKIN v2 (2026-04)` — EDITORIAL RESKIN v2 (2026-04) Warmer, quieter, high-end: beige canvas + charcoal ink + warm brown accent. Homepage parallax lives in home.css; this layer reskins storefront/chrome.
- `Buttons: quiet, rectangular, no gradient` — Buttons: quiet, rectangular, no gradient
- `Cards: flat, thin border, no heavy shadow` — Cards: flat, thin border, no heavy shadow
- `Header: centered editorial nav` — Header: centered editorial nav
- `Account page — uses the same type system as the homepage (Playfair / Inter / DM Mono)` — Account page — uses the same type system as the homepage (Playfair / Inter / DM Mono)
- `identity card` — identity card
- `main panel` — main panel
- `forms` — forms
- `addresses` — addresses
- `Mobile drawer` — Mobile drawer
- `Footer: minimal editorial` — Footer: minimal editorial
- `Storefront cards` — Storefront cards
- `Color swatches` — Color swatches
- `Section primitives` — Section primitives
- `Size selector` — Size selector
- `Legacy storefront overrides` — Legacy storefront overrides
- `Shop page` — Shop page
- `PDP` — PDP
- `Header: transparent at top, solid bar on scroll (all storefront pages)` — Header: transparent at top, solid bar on scroll (all storefront pages)

### resources/css/custom-reel.css
RINGKASAN: /sketch/custom — cinematic film-reel model selector. Dark editorial "projected film still" look: a fixed WebGL stage, goo type, a curved coverflow reel, grain/scanline overlay and scroll parallax. Scoped to .hm-page-choose-model so the rest of the storefront is untouched.
KOMENTAR:
- `BASE TOKENS` — BASE TOKENS
- `Fixed WebGL stage` — Fixed WebGL stage
- `Film overlay (grain + scanlines + vignette)` — Film overlay (grain + scanlines + vignette)
- `Layout` — Layout
- `Hero` — Hero
- `Hero intro` — Hero intro
- `Reel section` — Reel section
- `Coverflow carousel` — Coverflow carousel
- `Detail` — Detail
- `Parallax band` — Parallax band
- `Responsive` — Responsive
- `Reduced motion` — Reduced motion
- `Header: transparent over hero, solid bar on scroll` — Header: transparent over hero, solid bar on scroll
- `Mobile drawer (rendered as a sibling of the header)` — Mobile drawer (rendered as a sibling of the header)

### resources/css/home-v2.css
RINGKASAN: Homepage V2 — cinematic 3D collection stage
KOMENTAR:
- `BASE TOKENS & TYPOGRAPHY` — BASE TOKENS & TYPOGRAPHY
- `light chrome: header, drawer, footer` — light chrome: header, drawer, footer
- `STAGE` — STAGE
- `BAND` — BAND
- `SECTIONS` — SECTIONS
- `craft rows` — craft rows
- `collection grid` — collection grid
- `FAQ` — FAQ
- `final CTA` — final CTA
- `RESPONSIVE` — RESPONSIVE

### resources/css/home.css
RINGKASAN: File: resources/css/home.css Ringkasan: Stylesheet landing page homepage (kelas .shoe-*) — hero parallax 3D, koleksi produk, studio, galeri, proses, newsletter, dan footer editorial.
KOMENTAR:
- `BASE / TOKENS & PRIMITIVES` — BASE / TOKENS & PRIMITIVES
- `HEADER, NAV & MOBILE MENU` — HEADER, NAV & MOBILE MENU
- `HERO (CLASSIC)` — HERO (CLASSIC)
- `SECTION, COLLECTION & PRODUCT CARDS` — SECTION, COLLECTION & PRODUCT CARDS
- `STUDIO, GALLERY, FEATURES & FINAL CTA` — STUDIO, GALLERY, FEATURES & FINAL CTA
- `KEYFRAMES & RESPONSIVE BREAKPOINTS` — KEYFRAMES & RESPONSIVE BREAKPOINTS
- `Warm heritage editorial extensions.` — Warm heritage editorial extensions.
- `Clean heritage minimal: product-led, rectangular, and deliberately quiet.` — Clean heritage minimal: product-led, rectangular, and deliberately quiet.
- `Craft pass: motion, states, and accessibility` — Craft pass: motion, states, and accessibility
- `Buttons: strong ease-out, no overshoot, real press feedback.` — Buttons: strong ease-out, no overshoot, real press feedback.
- ``a { color: inherit }` outranks the base button colour, so restate it.` — `a { color: inherit }` outranks the base button colour, so restate it.
- `Hero entrance: one quiet rise per element, once per visit.` — Hero entrance: one quiet rise per element, once per visit.
- `Section reveals: fade and rise once, then stay put.` — Section reveals: fade and rise once, then stay put.
- `Mandatory tagline moment: words warm up in reading order.` — Mandatory tagline moment: words warm up in reading order.
- `Mobile menu: panel fades in, links arrive in reading order.` — Mobile menu: panel fades in, links arrive in reading order.
- `Newsletter states.` — Newsletter states.
- `Process progress: scale instead of animating width.` — Process progress: scale instead of animating width.
- `The editorial two-column shell must collapse before the product grid.` — The editorial two-column shell must collapse before the product grid.
- `Stack the hero so the photo never sits under the copy or the CTAs.` — Stack the hero so the photo never sits under the copy or the CTAs.
- `Parallax experience pass: pinned 3D hero + depth layers` — Parallax experience pass: pinned 3D hero + depth layers
- `Depth parallax chapters (pinned scroll story) + pointer depth layers` — Depth parallax chapters (pinned scroll story) + pointer depth layers
- `Pointer depth on the hero: layers drift on a fine pointer only.` — Pointer depth on the hero: layers drift on a fine pointer only.
- `Hero journey â€” one 3D shoe travels right -> centre -> left across two` — Hero journey â€” one 3D shoe travels right -> centre -> left across two chapters, with multi-layer background parallax and pointer depth.
- `FULL-PAGE SCROLL / PARALLAX PASS  (desktop-first)` — FULL-PAGE SCROLL / PARALLAX PASS  (desktop-first) Layered on top of the original landing styles.
- `Footer: full-bleed, readable on dark` — Footer: full-bleed, readable on dark
- `Editorial blockquote reset (AdminLTE leaks a blue bar)` — Editorial blockquote reset (AdminLTE leaks a blue bar)
- `Proof strip: slow marquee` — Proof strip: slow marquee
- `Journey orbit labels: recede behind the story chapter` — Journey orbit labels: recede behind the story chapter
- `Journey rail: chapter crossfade` — Journey rail: chapter crossfade
- `Collection: pinned horizontal rail` — Collection: pinned horizontal rail
- `Best sellers: single aligned rail` — Best sellers: single aligned rail
- `Ghost typography layers` — Ghost typography layers
- `Studio: floating rings` — Studio: floating rings
- `Re-enable the final shoe mark with depth` — Re-enable the final shoe mark with depth
- `Responsive fallbacks` — Responsive fallbacks
- `Clean pass: warm paper, quieter scale` — Clean pass: warm paper, quieter scale
- `Hover gallery controls for collection cards.` — Hover gallery controls for collection cards.
- `Silhouette rail: aligned cards, card-tier corners` — Silhouette rail: aligned cards, card-tier corners
- `Material stage (material information)` — Material stage (material information)
- `EDITORIAL PALETTE RESKIN v2 (2026-04)` — EDITORIAL PALETTE RESKIN v2 (2026-04) Values-only overrides: colors + type families. All transform / animation / sticky parallax rules above stay intact.
- `Serif swap: Playfair -> Cormorant Garamond across the landing` — Serif swap: Playfair -> Cormorant Garamond across the landing
- `Accent recolor: brass rings/labels -> cognac` — Accent recolor: brass rings/labels -> cognac
- `Journey / depth label pills: white instead of cream` — Journey / depth label pills: white instead of cream
- `Grain overlay: soften` — Grain overlay: soften
- `Buttons: rectangular charcoal` — Buttons: rectangular charcoal
- `Product photo frames: warm grey, square corners` — Product photo frames: warm grey, square corners
- `Product name serif` — Product name serif
- `Newsletter / footer blocks to warm ivory instead of dark olive` — Newsletter / footer blocks to warm ivory instead of dark olive
- `Links hover -> cognac` — Links hover -> cognac
- `SCROLL GALLERY  (3 drifting rows below "Most loved pairs")` — SCROLL GALLERY  (3 drifting rows below "Most loved pairs") Row 1 + 3 drift left -> right, row 2 drifts right -> left. Rows are wider than the viewport and clipped at the edges so the leading image is always cut off and no empty gap ever appears.
- `Sticky inside the process story needs an unclipped ancestor to pin.` — Sticky inside the process story needs an unclipped ancestor to pin.
- `Pinned sections: opaque + isolated so scrolling content never bleeds through.` — Pinned sections: opaque + isolated so scrolling content never bleeds through.

### resources/css/studio-scene.css
RINGKASAN: File: resources/css/studio-scene.css /sketch/custom — studio intro scene + grid ghost Adaptasi ringan konsep scene pivenilya.com, di-scope ke halaman pilih model. Palet mengikuti stage 3D yang sudah ada (#2e2f24 / brass #e3b552).
KOMENTAR:
- `SCENE SHELL & TOKENS` — SCENE SHELL & TOKENS
- `BACKGROUND DOTS, NOISE & DRIFT` — BACKGROUND DOTS, NOISE & DRIFT
- `INNER LAYOUT` — INNER LAYOUT
- `TOP BAR (BADGE, META, CLOCK)` — TOP BAR (BADGE, META, CLOCK)
- `HERO TITLE & LEAD` — HERO TITLE & LEAD
- `CTA ACTIONS` — CTA ACTIONS
- `BOTTOM INFO STRIP` — BOTTOM INFO STRIP
- `Reveal berlapis saat scene masuk.` — Reveal berlapis saat scene masuk.
- `Ghost label gooey di belakang grid model` — Ghost label gooey di belakang grid model
- `RESPONSIVE` — RESPONSIVE
- `REDUCED MOTION` — REDUCED MOTION

### tests/Feature/AdminOrderTest.php
RINGKASAN: Ringkasan: File ini menguji endpoint admin untuk manajemen order: proteksi akses, daftar order, pencarian, penugasan shipment, pembaruan status/stage produksi, serta pemakaian endpoint JSON untuk SPA statis.
KOMENTAR:
- `class AdminOrderTest` — File ini menguji endpoint admin untuk manajemen order: proteksi akses, daftar order, pencarian, penugasan shipment, pembaruan status/stage produksi, serta pemakaian endpoint JSON untuk SPA statis.
- `test_guests_are_redirected_and_customers_get_forbidden()` — Tamu diarahkan ke /login dan customer biasa mendapat 403 saat membuka halaman admin order.
- `test_admin_can_open_orders_page()` — Admin dapat membuka halaman daftar order lengkap dengan opsi kurir, stage, dan status.
- `test_admin_orders_support_search_and_pagination_meta()` — Endpoint order admin mendukung pencarian nomor order dan mengembalikan meta pagination serta statistik.
- `test_admin_can_assign_shipment_and_update_status()` — Admin dapat menetapkan shipment dan memperbarui status pengiriman, lalu stage produksi ikut maju.
- `test_admin_can_update_stage_and_resi_is_validated()` — Admin dapat mengubah stage produksi; nomor resi yang tidak valid ditolak validasi.
- `test_customers_cannot_call_admin_actions()` — Customer biasa tidak boleh memanggil aksi admin dan stage order tetap tidak berubah.
- `test_static_spa_can_use_json_admin_endpoints()` — Endpoint JSON admin dipakai SPA statis untuk melihat, menugaskan shipment, validasi 422, dan membaca resi.

### tests/Feature/AdminProductTest.php
RINGKASAN: Ringkasan: File ini menguji CRUD produk lewat endpoint admin: proteksi akses customer, daftar & pencarian produk, pembuatan, pembaruan, penghapusan, serta validasi slug unik dan harga.
KOMENTAR:
- `class AdminProductTest` — File ini menguji CRUD produk lewat endpoint admin: proteksi akses customer, daftar & pencarian produk, pembuatan, pembaruan, penghapusan, serta validasi slug unik dan harga.
- `test_customer_cannot_access_admin_products()` — Customer biasa ditolak (403) saat mengakses endpoint admin produk.
- `test_admin_can_list_and_search_products()` — Admin dapat menampilkan seluruh produk dan mencari berdasarkan kata kunci.
- `test_admin_can_create_update_and_delete_product()` — Admin dapat membuat, memperbarui, lalu menghapus produk melalui endpoint JSON.
- `test_create_validates_unique_slug_and_price()` — Pembuatan produk menolak slug duplikat dan harga negatif.

### tests/Feature/ApplicationBootTest.php
RINGKASAN: Ringkasan: File ini memastikan aplikasi Laravel dapat boot melalui HTTP kernel seperti alur public/index.php, mencegah regresi error BindingResolutionException config saat request pertama.
KOMENTAR:
- `class ApplicationBootTest` — File ini memastikan aplikasi Laravel dapat boot melalui HTTP kernel seperti alur public/index.
- `test_http_kernel_boots_the_same_way_index_php_does()` — Kernel HTTP merespon request /login dengan status 200 mengikuti alur boot index.php.

### tests/Feature/AuthHardeningTest.php
RINGKASAN: Ringkasan: File ini menguji penguatan autentikasi: rate limit login, login valid, lupa password, reset password dengan token valid, dan penolakan token reset tidak valid.
KOMENTAR:
- `class AuthHardeningTest` — File ini menguji penguatan autentikasi: rate limit login, login valid, lupa password, reset password dengan token valid, dan penolakan token reset tidak valid.
- `test_login_is_rate_limited_after_five_failures()` — Login dibatasi setelah lima kali gagal dan mengembalikan respons 429.
- `test_valid_login_returns_json_redirect()` — Login valid mengembalikan JSON ok dan redirect ke dashboard order.
- `test_forgot_password_sends_reset_notification()` — Permintaan lupa password mengirim notifikasi reset ke email terdaftar.
- `test_user_can_reset_password_with_valid_token()` — Reset password dengan token valid mengganti password dan menghapus token reset.
- `test_reset_password_rejects_invalid_token()` — Reset password dengan token tidak valid ditolak dan password lama tetap berlaku.

### tests/Feature/CheckoutFlowTest.php
RINGKASAN: Ringkasan: File ini menguji alur checkout menyeluruh: menambah sepatu custom ke cart, membuat order, autentikasi wajib, batas order aktif, registrasi customer, dan validasi item cart.
KOMENTAR:
- `class CheckoutFlowTest` — File ini menguji alur checkout menyeluruh: menambah sepatu custom ke cart, membuat order, autentikasi wajib, batas order aktif, registrasi customer, dan validasi item cart.
- `test_customer_can_add_custom_shoe_to_cart_and_create_order()` — Alur penuh: tambah sepatu custom ke cart, checkout, dan order tersimpan dengan subtotal, ongkir, total, dan DP yang benar.
- `test_checkout_requires_authentication_and_order_dashboard_is_private()` — Halaman checkout dan dashboard order mewajibkan login.
- `test_checkout_respects_active_order_limit()` — Checkout menolak jika batas pesanan aktif per user sudah tercapai.
- `test_customer_can_register_and_access_private_order_dashboard()` — Registrasi membuat akun, login, lalu dashboard order privat dapat diakses.
- `test_cart_rejects_unknown_models_and_invalid_customization_values()` — Cart menolak model tidak dikenal (404) dan nilai kustomisasi tidak valid (422).
- `test_static_spa_json_endpoints_expose_cart_checkout_and_auth()` — Endpoint JSON untuk SPA statis mencakup status auth, operasi cart, dan data checkout.

### tests/Feature/DemoFlowTest.php
RINGKASAN: Ringkasan: File ini menguji mode pembayaran demo: checkout via gateway demo, simulasi DP dan pelunasan, tampilan instrumen QRIS/virtual account, proteksi akses, dan simulasi pemajuan order produksi hingga terkirim.
KOMENTAR:
- `class DemoFlowTest` — File ini menguji mode pembayaran demo: checkout via gateway demo, simulasi DP dan pelunasan, tampilan instrumen QRIS/virtual account, proteksi akses, dan simulasi pemajuan order produksi hingga terkirim.
- `test_checkout_uses_demo_gateway_and_redirects_to_demo_page()` — Checkout memakai gateway demo dan mengarahkan ke halaman pembayaran demo.
- `test_customer_can_simulate_dp_and_settlement_payment()` — Customer menyimulasikan pembayaran DP lalu pelunasan setelah order siap kirim.
- `test_demo_page_shows_qris_instrument()` — Halaman demo menampilkan instrumen QRIS beserta NMID dan tombol simulasi.
- `test_demo_page_shows_virtual_account_numbers()` — Halaman demo menampilkan nomor virtual account untuk metode pembayaran VA.
- `test_checkout_json_response_redirects_to_demo_payment()` — Respons JSON checkout menyertakan payment_url menuju halaman demo.
- `test_other_customer_cannot_open_demo_payment()` — Customer lain tidak boleh membuka halaman pembayaran demo milik pengguna lain.
- `test_demo_payment_is_not_available_when_disabled()` — Halaman demo tidak tersedia (404) saat mode demo dimatikan.
- `test_demo_payment_is_blocked_in_production_even_when_flag_is_on()` — Mode demo tetap diblokir di environment production meskipun flag aktif.
- `test_demo_can_advance_order_from_production_to_delivered()` — Mode demo memajukan order dari produksi hingga terkirim dan berstatus selesai.
- `test_demo_cannot_advance_before_dp_is_paid()` — Order tidak bisa dimajukan sebelum pembayaran DP diterima.

### tests/Feature/EmailVerificationTest.php
RINGKASAN: Ringkasan: File ini menguji verifikasi email: pembatasan checkout bagi akun belum verifikasi, akses setelah verifikasi, kirim ulang email, tautan bertanda tangan, dan penolakan tanda tangan tidak valid.
KOMENTAR:
- `class EmailVerificationTest` — File ini menguji verifikasi email: pembatasan checkout bagi akun belum verifikasi, akses setelah verifikasi, kirim ulang email, tautan bertanda tangan, dan penolakan tanda tangan tidak valid.
- `test_unverified_customer_is_blocked_from_checkout()` — Customer yang belum verifikasi email diblokir dari checkout dan dashboard order.
- `test_verified_customer_can_access_orders()` — Customer yang sudah verifikasi email dapat mengakses dashboard order.
- `test_customer_can_resend_verification_email()` — Customer dapat meminta pengiriman ulang email verifikasi.
- `test_signed_link_verifies_email()` — Tautan verifikasi bertanda tangan memverifikasi email dan mengarahkan ke halaman order.
- `test_invalid_signature_is_rejected()` — Tautan verifikasi tanpa tanda tangan valid ditolak (403).
- `test_registration_sends_verification_when_enabled()` — Registrasi mengirim email verifikasi saat fitur diaktifkan.
- `test_verification_not_required_when_disabled()` — Verifikasi email tidak diwajibkan saat fitur dimatikan.

### tests/Feature/InvoiceTest.php
RINGKASAN: Ringkasan: File ini menguji akses invoice order: pemilik dapat membuka, customer lain ditolak, admin dapat membuka invoice mana pun, dan tamu diarahkan ke login.
KOMENTAR:
- `class InvoiceTest` — File ini menguji akses invoice order: pemilik dapat membuka, customer lain ditolak, admin dapat membuka invoice mana pun, dan tamu diarahkan ke login.
- `test_owner_can_open_invoice()` — Pemilik order dapat membuka invoice dan melihat nomor order serta tombol cetak PDF.
- `test_other_customer_cannot_open_invoice()` — Customer lain tidak boleh membuka invoice order milik orang lain.
- `test_admin_can_open_any_invoice()` — Admin dapat membuka invoice order mana pun.
- `test_guest_is_redirected_to_login()` — Tamu diarahkan ke halaman login saat membuka invoice.

### tests/Feature/NewsletterTest.php
RINGKASAN: Ringkasan: File ini menguji langganan newsletter: berlangganan dengan email idempoten, honeypot diabaikan, rate limit, dan ekspor subscriber sebagai CSV oleh admin.
KOMENTAR:
- `class NewsletterTest` — File ini menguji langganan newsletter: berlangganan dengan email idempoten, honeypot diabaikan, rate limit, dan ekspor subscriber sebagai CSV oleh admin.
- `test_visitor_can_subscribe_and_duplicate_is_idempotent()` — Pengunjung dapat berlangganan; email duplikat tidak membuat baris baru.
- `test_honeypot_is_silently_ignored()` — Field honeypot mengabaikan submit bot tanpa menyimpan subscriber.
- `test_subscribe_is_rate_limited()` — Langganan newsletter dibatasi rate setelah beberapa kali permintaan.
- `test_admin_can_export_subscribers_as_csv()` — Admin dapat mengekspor daftar subscriber dalam format CSV.

### tests/Feature/OrderCancelTest.php
RINGKASAN: Ringkasan: File ini menguji pembatalan order: customer membatalkan order belum dibayar, tidak dapat membatalkan setelah DP, customer lain ditolak, dan pembayaran terhenti setelah dibatalkan.
KOMENTAR:
- `class OrderCancelTest` — File ini menguji pembatalan order: customer membatalkan order belum dibayar, tidak dapat membatalkan setelah DP, customer lain ditolak, dan pembayaran terhenti setelah dibatalkan.
- `test_customer_can_cancel_unpaid_order()` — Customer dapat membatalkan order belum dibayar dan pembayaran DP menjadi expired.
- `test_customer_cannot_cancel_after_dp_paid()` — Order yang sudah membayar DP tidak dapat dibatalkan customer.
- `test_other_customer_cannot_cancel_order()` — Customer lain tidak boleh membatalkan order milik pengguna lain.
- `test_payment_cannot_start_after_cancellation()` — Pembayaran tidak bisa dimulai setelah order dibatalkan.

### tests/Feature/OrderNotificationTest.php
RINGKASAN: Ringkasan: File ini menguji notifikasi order: email order dibuat diantre saat checkout dan webhook pembayaran lunas mengirim email serta WhatsApp bila dikonfigurasi.
KOMENTAR:
- `class OrderNotificationTest` — File ini menguji notifikasi order: email order dibuat diantre saat checkout dan webhook pembayaran lunas mengirim email serta WhatsApp bila dikonfigurasi.
- `test_checkout_queues_order_created_email()` — Order baru mengantrekan email notifikasi "pesanan diterima" kepada customer.
- `test_paid_webhook_queues_payment_email_and_sends_whatsapp_when_configured()` — Webhook pembayaran lunas mengantrekan email DP dan mengirim pesan WhatsApp via fonnte.

### tests/Feature/PaymentFlowTest.php
RINGKASAN: Ringkasan: File ini menguji alur pembayaran Midtrans: pembuatan pembayaran DP dan redirect ke Snap, webhook valid, penolakan signature salah, signature secret key, pelunasan, dan penandaan manual oleh admin.
KOMENTAR:
- `class PaymentFlowTest` — File ini menguji alur pembayaran Midtrans: pembuatan pembayaran DP dan redirect ke Snap, webhook valid, penolakan signature salah, signature secret key, pelunasan, dan penandaan manual oleh admin.
- `test_checkout_creates_dp_payment_and_redirects_to_snap()` — Checkout membuat pembayaran DP Midtrans dan mengarahkan pengguna ke halaman Snap.
- `test_valid_webhook_marks_dp_paid_and_starts_production()` — Webhook valid menandai DP lunas, memulai produksi, dan idempoten saat dikirim ulang.
- `test_webhook_rejects_invalid_signature()` — Webhook dengan signature tidak valid ditolak dan status pembayaran tetap pending.
- `test_webhook_uses_signature_secret_key_when_configured()` — Webhook memakai signature secret key khusus bila dikonfigurasi.
- `test_settlement_webhook_marks_order_paid()` — Webhook pelunasan menandai order sebagai lunas penuh.
- `test_customer_cannot_pay_settlement_before_dp()` — Customer tidak bisa membayar pelunasan sebelum DP terbayar.
- `test_admin_can_mark_dp_paid_manually()` — Admin dapat menandai DP lunas secara manual dengan pencatat verifikator.

### tests/Feature/ProfileTest.php
RINGKASAN: Ringkasan: File ini menguji pengelolaan profil customer: melihat dan memperbarui data diri, mengganti password, mengelola alamat default, prefill checkout, ukuran kaki, dan avatar.
KOMENTAR:
- `class ProfileTest` — File ini menguji pengelolaan profil customer: melihat dan memperbarui data diri, mengganti password, mengelola alamat default, prefill checkout, ukuran kaki, dan avatar.
- `test_guest_cannot_open_profile()` — Tamu diarahkan ke halaman login saat membuka profil.
- `test_customer_can_view_and_update_profile()` — Customer dapat melihat dan memperbarui nama, email, dan telepon.
- `test_customer_can_change_password_with_current_password()` — Customer dapat mengganti password dengan menyertakan password lama yang benar.
- `test_password_change_rejects_wrong_current_password()` — Penggantian password ditolak jika password lama salah.
- `test_customer_can_manage_default_address()` — Customer mengelola alamat: alamat pertama menjadi default, set default, dan hapus dengan fallback default.
- `test_customer_cannot_edit_other_customers_address()` — Customer tidak boleh mengubah alamat milik customer lain.
- `test_checkout_prefills_default_address()` — Checkout mengisi otomatis alamat default user.
- `test_customer_can_save_biodata_and_foot_measurements()` — Customer menyimpan biodata dan ukuran kaki, lalu terbaca kembali di profil.
- `test_measurements_validation_rejects_out_of_range_values()` — Validasi ukuran kaki menolak nilai di luar rentang yang wajar.
- `test_measurements_accept_partial_update_and_blank_becomes_null()` — Pembaruan ukuran parsial diterima dan field yang dikosongkan menjadi null.
- `test_guest_cannot_save_measurements()` — Tamu tidak terautentikasi saat mencoba menyimpan ukuran kaki.
- `test_customer_can_upload_and_remove_avatar()` — Customer dapat mengunggah, mengambil, dan menghapus avatar.
- `test_avatar_upload_rejects_non_image_and_guest()` — Unggah avatar menolak file non-gambar dan pengguna tamu.

### tests/Feature/SecurityHardeningTest.php
RINGKASAN: Ringkasan: File ini menguji penguatan keamanan aplikasi: perlindungan enumerasi email, rate limit per IP, keamanan unggahan, kuota produksi, header keamanan, ekspor CSV, dan proteksi order batal.
KOMENTAR:
- `class SecurityHardeningTest` — File ini menguji penguatan keamanan aplikasi: perlindungan enumerasi email, rate limit per IP, keamanan unggahan, kuota produksi, header keamanan, ekspor CSV, dan proteksi order batal.
- `test_forgot_password_does_not_reveal_missing_email()` — Lupa password tidak membocorkan apakah email terdaftar atau tidak.
- `test_auth_is_limited_per_ip_across_many_emails()` — Rate limit login berlaku per IP meskipun mencoba banyak email berbeda.
- `test_guest_cannot_upload_foot_photo()` — Tamu tidak bisa mengunggah foto kaki melalui endpoint cart.
- `test_client_supplied_foot_photo_path_is_ignored()` — Path foto kaki dari client diabaikan untuk mencegah path traversal.
- `test_unpaid_orders_do_not_consume_daily_capacity()` — Order yang belum dibayar tidak memakan kuota produksi harian.
- `test_paid_orders_consume_daily_capacity()` — Order yang sudah dibayar memakan kuota produksi dan menolak checkout baru.
- `test_invoice_is_not_cacheable()` — Invoice mengirim header noindex dan Cache-Control no-store/private.
- `test_registration_does_not_reveal_existing_email()` — Registrasi memberi respons identik untuk email baru maupun yang sudah terdaftar.
- `test_security_headers_are_present()` — Header keamanan standar (nosniff, frame-options, referrer-policy) tersedia.
- `test_newsletter_export_neutralises_formula_cells()` — Ekspor CSV menetralkan sel yang berisi formula spreadsheet.
- `test_cancelled_order_cannot_be_reactivated_by_stage_update()` — Order yang dibatalkan tidak bisa diaktifkan ulang melalui pembaruan stage.

### tests/Feature/SeoRoutesTest.php
RINGKASAN: Ringkasan: File ini menguji route SEO: robots.txt menunjuk ke sitemap dan sitemap.xml memuat URL storefront serta produk.
KOMENTAR:
- `class SeoRoutesTest` — File ini menguji route SEO: robots.
- `test_robots_txt_points_to_sitemap()` — robots.txt menunjuk ke sitemap.xml dan melarang perayapan /admin.
- `test_sitemap_lists_sketch_and_product_urls()` — sitemap.xml memuat URL halaman sketch dan produk.

### tests/Feature/ShipmentTrackingTest.php
RINGKASAN: Ringkasan: File ini menguji pelacakan pengiriman: stage awal order, penugasan resi, pembaruan status dan event, deduplikasi event, sync provider, dashboard timeline, command artisan, dan backfill status lama.
KOMENTAR:
- `class ShipmentTrackingTest` — File ini menguji pelacakan pengiriman: stage awal order, penugasan resi, pembaruan status dan event, deduplikasi event, sync provider, dashboard timeline, command artisan, dan backfill status lama.
- `test_new_order_defaults_to_queued_production_stage()` — Order baru default berada pada stage produksi queued.
- `test_assign_shipment_stores_courier_and_resi()` — Penugasan shipment menyimpan kurir dan resi serta menyediakan deep link pelacakan.
- `test_status_update_records_event_and_advances_production_stage()` — Pembaruan status mencatat event dan memajukan stage produksi hingga delivered.
- `test_duplicate_events_are_not_recorded_twice()` — Event dengan dedupe key sama tidak dicatat dua kali.
- `test_manual_provider_sync_is_safe_noop()` — Sinkronisasi provider manual berjalan aman tanpa auto-sync.
- `test_order_dashboard_exposes_timeline_and_shipment()` — Dashboard order menampilkan timeline pelacakan dan data shipment.
- `test_assign_command_validates_and_normalizes_resi()` — Command shipping:assign menormalkan nomor resi dan menolak format yang salah.
- `test_backfill_maps_legacy_order_status_to_stage()` — Command backfill memetakan status order lama ke stage produksi.
- `test_backfill_skips_orders_already_managed_by_tracker()` — Backfill melewati order yang sudah dikelola oleh tracker.
- `test_order_dashboard_json_endpoint_feeds_static_spa()` — Endpoint JSON dashboard order memasok data pelacakan ke SPA statis.

### tests/Feature/ShippingRateTest.php
RINGKASAN: Ringkasan: File ini menguji perhitungan ongkos kirim: fallback tarif flat tanpa API key Biteship, pemetaan tarif Biteship, validasi ulang harga saat checkout, dan penolakan tarif dinamis tidak dikenal.
KOMENTAR:
- `class ShippingRateTest` — File ini menguji perhitungan ongkos kirim: fallback tarif flat tanpa API key Biteship, pemetaan tarif Biteship, validasi ulang harga saat checkout, dan penolakan tarif dinamis tidak dikenal.
- `test_rates_endpoint_falls_back_to_flat_rates_without_biteship_key()` — Endpoint tarif memakai tarif flat bila API key Biteship tidak tersedia.
- `test_rates_endpoint_maps_biteship_pricing()` — Endpoint tarif memetakan respons harga Biteship ke format internal.
- `test_checkout_revalidates_dynamic_shipping_price()` — Checkout memvalidasi ulang harga ongkir dinamis sebelum order dibuat.
- `test_checkout_rejects_unknown_dynamic_rate()` — Checkout menolak tarif dinamis yang tidak dikenal.

### tests/Feature/StorefrontRoutesTest.php
RINGKASAN: Ringkasan: File ini menguji ketersediaan route storefront: halaman publik, halaman produk & kustomisasi tiap model, halaman legal, token CSRF, dan penanganan slug tidak dikenal.
KOMENTAR:
- `class StorefrontRoutesTest` — File ini menguji ketersediaan route storefront: halaman publik, halaman produk & kustomisasi tiap model, halaman legal, token CSRF, dan penanganan slug tidak dikenal.
- `test_storefront_pages_are_available()` — Semua halaman storefront utama dapat diakses dan root redirect ke /sketch/home.
- `test_each_configured_model_has_product_and_customization_pages()` — Tiap model memiliki halaman produk, kustomisasi, dan preview.
- `test_legal_pages_expose_their_content()` — Halaman legal menampilkan komponen Legal dengan jenis konten yang sesuai.
- `test_csrf_token_endpoint_returns_a_token()` — Endpoint csrf-token mengembalikan token berupa string non-kosong.
- `test_database_backed_products_are_available()` — Produk yang tersimpan di database dapat dibuka di /products/{slug}.
- `test_catalog_only_slug_renders_3d_configurator_page()` — Slug khusus katalog tetap merender halaman configurator 3D.
- `test_sketch_product_detail_always_has_sizes()` — Detail produk sketch selalu menyertakan ukuran dan galeri.
- `test_unknown_product_and_model_slugs_return_not_found()` — Slug produk/model yang tidak dikenal mengembalikan respons 404.

### tests/TestCase.php
RINGKASAN: Ringkasan: Base TestCase yang diwariskan semua test Feature dan Unit Laravel.
KOMENTAR:
- `Base test case untuk seluruh test Feature dan Un` — Base test case untuk seluruh test Feature dan Unit Laravel.

### tests/Unit/PublicFileResolverTest.php
RINGKASAN: Ringkasan: File ini menguji resolver file statis di server.php untuk memblokir path traversal, file source PHP, dan file tersembunyi, sambil tetap melayani aset publik yang valid.
KOMENTAR:
- `class PublicFileResolverTest` — Regresi untuk celah path traversal di server.php:
- `test_serves_real_public_files()` — Resolver melayani file statis publik yang valid seperti aset JS dan robots.txt.
- `test_blocks_path_traversal_variants()` — Resolver memblokir berbagai varian path traversal termasuk encoded dan null byte.
- `test_blocks_php_source_and_hidden_files()` — Resolver memblokir source PHP dan file tersembunyi seperti .htaccess.
- `test_blocks_root_and_empty_uri()` — Resolver memblokir URI root dan string kosong.

### tests/e2e/account.spec.js
RINGKASAN: Test E2E Playwright: registrasi, update profil, simpan alamat, dan prefill alamat saat checkout.
KOMENTAR:
- `uniqueEmail()` — Membuat email unik per-run agar tidak bentrok dengan data test sebelumnya.
- `register()` — Helper: buka /register, isi form, submit, lalu tunggu sampai masuk halaman order.
- `test()` — Skenario: customer baru bisa registrasi, ubah profil, lalu menambah alamat utama.
- `test()` — Skenario: alamat yang disimpan di profil otomatis terisi (prefill) saat mulai checkout.

### tests/e2e/checkout.spec.js
RINGKASAN: Test E2E Playwright: alur checkout lengkap dari tambah-ke-keranjang sampai bayar demo & dashboard order.
KOMENTAR:
- `uniqueEmail()` — Membuat email unik per-run agar tidak bentrok dengan data test sebelumnya.
- `register()` — Helper: buka /register, isi form, submit, lalu tunggu sampai masuk halaman order.
- `test()` — Skenario: checkout produk dengan pembayaran demo (DP) sampai order tampil di dashboard.
- `sketch` — ');

### tests/e2e/storefront.spec.js
RINGKASAN: Test E2E Playwright (smoke): memastikan halaman storefront, halaman legal, dan endpoint SEO tampil.
KOMENTAR:
- `test()` — Skenario: halaman utama, shop, dan detail produk storefront dirender dengan konten kunci.
- `test()` — Skenario: halaman legal (terms/privacy/warranty) dan endpoint robots.txt + sitemap.xml tersedia.

---

_Dokumen dibangun otomatis dari komentar di source. Total 188 file dalam 7 area._

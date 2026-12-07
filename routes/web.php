<?php

/**
 * routes/web.php
 * Rute web utama aplikasi (auth, checkout, pembayaran, akun, admin).
 */

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VerificationController;

// Rute halaman sketch/SPA (didefinisikan di routes/sketch.php).
require __DIR__ . '/sketch.php';

// Grup tamu: login, register, lupa & reset password (dibatasi throttle auth).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:auth')->name('login.store');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'registerStore'])->middleware('throttle:auth')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:auth')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth')->name('password.update');
});
// Rute logout (butuh login).
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

// Grup terautentikasi: verifikasi email.
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

// SPA statis butuh tahu status login tanpa membaca props Inertia.
Route::get('/auth/user', function () {
    $user = request()->user();

    return response()->json([
        'user' => $user ? [
            ...$user->only('id', 'name', 'email', 'is_admin', 'email_verified_at'),
            'avatar_url' => $user->avatar_path ? route('account.avatar', ['v' => optional($user->updated_at)->timestamp]) : null,
        ] : null,
    ])->header('Cache-Control', 'no-store');
})->name('auth.user');

// Segarkan token CSRF tanpa memuat ulang halaman (dipakai saat request kena 419).
Route::get('/csrf-token', fn () => response()
    ->json(['token' => csrf_token()])
    ->header('Cache-Control', 'no-store'));

Route::post('/newsletter', [\App\Http\Controllers\NewsletterController::class, 'store'])
    ->middleware('throttle:newsletter')
    ->name('newsletter.store');

// Sajikan favicon SVG statis.
Route::get('/favicon.ico', function () {
    return response()->file(public_path('favicon.svg'), [
        'Content-Type' => 'image/svg+xml',
    ]);
});

// Rute keranjang belanja (CRUD item, throttled).
Route::post('/cart', [CartController::class, 'store'])->middleware('throttle:cart')->name('cart.store');
Route::patch('/cart/{item}', [CartController::class, 'update'])->middleware('throttle:cart')->name('cart.update');
Route::delete('/cart/{item}', [CartController::class, 'destroy'])->middleware('throttle:cart')->name('cart.destroy');
Route::get('/sketch/cart', [CartController::class, 'index'])->name('sketch.cart');
// Rute checkout: halaman, simpan pesanan, dan estimasi tarif kirim.
Route::get('/checkout', [CheckoutController::class, 'create'])->middleware(['auth', 'verified.shop'])->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware(['auth', 'verified.shop', 'throttle:checkout'])->name('checkout.store');
Route::post('/checkout/shipping-rates', [CheckoutController::class, 'shippingRates'])->middleware(['auth', 'verified.shop', 'throttle:shipping-rates'])->name('checkout.shipping-rates');
Route::get('/sketch/checkout', fn () => redirect()->route('checkout.create'))->middleware(['auth', 'verified.shop'])->name('sketch.checkout');
Route::get('/sketch/account/orders', [OrderController::class, 'index'])->middleware(['auth', 'verified.shop'])->name('sketch.orders');
Route::get('/sketch/account/profile', [ProfileController::class, 'show'])->middleware('auth')->name('sketch.profile');

// Grup akun: avatar, profil, ukuran kaki, password, dan alamat.
Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/avatar', [ProfileController::class, 'avatar'])->name('avatar');
    Route::post('/avatar', [ProfileController::class, 'updateAvatar'])->name('avatar.update');
    Route::delete('/avatar', [ProfileController::class, 'destroyAvatar'])->name('avatar.destroy');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/measurements', [ProfileController::class, 'updateMeasurements'])->name('measurements.update');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::post('/addresses', [ProfileController::class, 'storeAddress'])->name('addresses.store');
    Route::put('/addresses/{address}', [ProfileController::class, 'updateAddress'])->name('addresses.update');
    Route::delete('/addresses/{address}', [ProfileController::class, 'destroyAddress'])->name('addresses.destroy');
    Route::post('/addresses/{address}/default', [ProfileController::class, 'defaultAddress'])->name('addresses.default');
});

// Grup transaksi customer: invoice, batal, bayar DP, pelunasan, sinkron.
Route::middleware(['auth', 'verified.shop'])->group(function () {
    Route::get('/orders/{order}/invoice', [\App\Http\Controllers\InvoiceController::class, 'show'])->name('orders.invoice');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware('throttle:payments')->name('orders.cancel');
    Route::post('/orders/{order}/payments/dp', [PaymentController::class, 'payDp'])->middleware('throttle:payments')->name('payments.dp');
    Route::post('/orders/{order}/payments/settlement', [PaymentController::class, 'paySettlement'])->middleware('throttle:payments')->name('payments.settlement');
    Route::post('/orders/{order}/payments/sync', [PaymentController::class, 'sync'])->middleware('throttle:payments')->name('payments.sync');
});

// Mode presentasi: pembayaran palsu dan progres order tanpa panel admin.
// Controller mengembalikan 404 kalau PAYMENT_DEMO_ENABLED=false.
Route::middleware(['auth', 'verified.shop', 'throttle:demo'])->prefix('demo')->name('demo.')->group(function () {
    Route::get('/payments/{payment}', [DemoController::class, 'showPayment'])->name('payments.show');
    Route::post('/payments/{payment}/pay', [DemoController::class, 'pay'])->name('payments.pay');
    Route::post('/payments/{payment}/fail', [DemoController::class, 'fail'])->name('payments.fail');
    Route::post('/orders/{order}/advance', [DemoController::class, 'advanceOrder'])->name('orders.advance');
});

// Webhook Midtrans: tanpa auth/CSRF, diverifikasi lewat signature.
Route::post('/payments/midtrans/notification', [PaymentController::class, 'notification'])
    ->middleware('throttle:120,1')
    ->name('payments.midtrans.notification');
Route::get('/payments/finish', fn () => redirect()->route('sketch.orders')->with('success', 'Pembayaran sedang diproses.'))->name('payments.finish');

// Rute admin: kelola order, pengiriman, pembayaran, newsletter, produk.
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/orders', [\App\Http\Controllers\Admin\OrderController::class, 'index'])->name('orders');
    Route::post('/orders/{order}/shipment', [\App\Http\Controllers\Admin\OrderController::class, 'assignShipment'])->name('orders.shipment');
    Route::post('/orders/{order}/status', [\App\Http\Controllers\Admin\OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/stage', [\App\Http\Controllers\Admin\OrderController::class, 'updateStage'])->name('orders.stage');
    Route::get('/orders/{order}/items/{item}/foot-photo', [\App\Http\Controllers\Admin\OrderController::class, 'footPhoto'])->name('orders.foot-photo');
    Route::post('/orders/{order}/payments/mark-paid', [\App\Http\Controllers\Admin\OrderController::class, 'markPayment'])->name('orders.payments.mark-paid');
    Route::post('/orders/{order}/cancel', [\App\Http\Controllers\Admin\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/newsletter/export', [\App\Http\Controllers\Admin\NewsletterController::class, 'export'])->name('newsletter.export');
    Route::get('/products', [\App\Http\Controllers\Admin\ProductController::class, 'index'])->name('products');
    Route::post('/products', [\App\Http\Controllers\Admin\ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [\App\Http\Controllers\Admin\ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [\App\Http\Controllers\Admin\ProductController::class, 'destroy'])->name('products.destroy');
});

// Rute SEO.
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

// Halaman utama dialihkan ke beranda sketch.
Route::get('/', function () {
    return redirect()->route('sketch.home');
});

// Grup katalog produk (Inertia).
Route::middleware('inertia')->group(function () {
    Route::get('/products', [\App\Http\Controllers\ProductController::class, 'index'])
        ->name('products.index');

    Route::get('/products/{slug}', [\App\Http\Controllers\ProductController::class, 'show'])
        ->name('products.show');
});

<?php

/**
 * routes/sketch.php
 * Rute halaman sketch/SPA (home, shop, customizer, legal).
 */

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Support\SketchCatalog;

// Katalog statis: model, elemen kustom, ukuran, dan chart.
$catalog = SketchCatalog::catalog();
$MODELS = $catalog['models'];
$CUSTOM_ELEMENTS = $catalog['elements'];
$SIZES = $catalog['sizes'] ?? [39, 40, 41, 42, 43, 44, 45];
$HIGHLIGHTS = $catalog['highlights'] ?? [];
$SIZE_CHART = $catalog['size_chart'] ?? [];
$LEAD_TIME = $catalog['lead_time'] ?? '+/- 7 hari';
$LEAD_TIME_NOTE = $catalog['lead_time_note'] ?? '+/- 7 hari kerja';

// Grup sketch: semua halaman publik berprefix /sketch.
Route::middleware('inertia')->prefix('sketch')->name('sketch.')->group(function () use ($MODELS, $CUSTOM_ELEMENTS, $SIZES, $HIGHLIGHTS, $SIZE_CHART, $LEAD_TIME, $LEAD_TIME_NOTE) {
    // Redirect indeks ke beranda sketch.
    Route::get('/', function () {
        return Inertia::location(route('sketch.home'));
    })->name('index');

    // Beranda sketch.
    Route::get('/home', function () use ($MODELS) {
        return Inertia::render('Sketch/Home', [
            'models' => $MODELS,
        ]);
    })->name('home');

    // Varian beranda alternatif.
    Route::get('/home-v2', function () use ($MODELS) {
        return Inertia::render('Sketch/HomeV2', [
            'models' => $MODELS,
        ]);
    })->name('home-v2');

    // Halaman shop dengan varian preset tiap model.
    Route::get('/shop', function () use ($MODELS) {
        return Inertia::render('Sketch/Shop', [
            'presets' => array_map(fn ($m) => [
                ...$m,
                'preset_variants' => [
                    ['n' => 'Classic '.$m['name'], 'p' => $m['price']],
                    ['n' => 'Heritage Edition', 'p' => $m['price'] + 180000],
                    ['n' => 'Daily Pack + Care Kit', 'p' => $m['price'] + 250000],
                ],
            ], $MODELS),
        ]);
    })->name('shop');

    // Detail produk dengan highlight, ukuran, dan lead time.
    Route::get('/shop/{slug}', function ($slug) use ($MODELS, $SIZES, $HIGHLIGHTS, $LEAD_TIME) {
        $p = collect($MODELS)->firstWhere('slug', $slug);
        abort_unless($p, 404);

        return Inertia::render('Sketch/ProductDetail', [
            'product' => [
                ...$p,
                'highlights' => $HIGHLIGHTS,
                'sizes' => $SIZES,
                'lead_time' => $LEAD_TIME,
            ],
        ]);
    })->name('product-detail');

    // Pilih model untuk kustomisasi.
    Route::get('/custom', function () use ($MODELS) {
        return Inertia::render('Sketch/ChooseModel', [
            'models' => $MODELS,
        ]);
    })->name('choose-model');

    // Konfigurator 3D untuk model tertentu.
    Route::get('/custom/{slug}', function ($slug) use ($MODELS, $CUSTOM_ELEMENTS) {
        $m = collect($MODELS)->firstWhere('slug', $slug);
        abort_unless($m, 404);

        return Inertia::render('Sketch/Customizer', [
            'model' => [...$m, 'custom_elements' => SketchCatalog::elementsFor($slug)],
            'elements' => array_values(array_filter($CUSTOM_ELEMENTS, fn ($element) => in_array($element['slug'], SketchCatalog::elementsFor($slug), true))),
        ]);
    })->name('customizer');

    // Pratinjau hasil kustomisasi + info garansi.
    Route::get('/custom/{slug}/preview', function ($slug) use ($MODELS, $CUSTOM_ELEMENTS, $LEAD_TIME_NOTE) {
        $m = collect($MODELS)->firstWhere('slug', $slug);
        abort_unless($m, 404);

        return Inertia::render('Sketch/CustomizerPreview', [
            'model' => [...$m, 'custom_elements' => SketchCatalog::elementsFor($slug)],
            'elements' => array_values(array_filter($CUSTOM_ELEMENTS, fn ($element) => in_array($element['slug'], SketchCatalog::elementsFor($slug), true))),
            'lead_time' => $LEAD_TIME_NOTE,
            'garansi' => '3 hari (video unboxing wajib)',
        ]);
    })->name('customizer-preview');

    // Panduan ukuran (chart ukuran).
    Route::get('/sizing', function () use ($SIZE_CHART) {
        return Inertia::render('Sketch/Sizing', [
            'chart' => $SIZE_CHART,
            'next_url' => route('sketch.cart'),
        ]);
    })->name('sizing');

    // Halaman cerita brand.
    Route::get('/our-story', function () {
        return Inertia::render('Sketch/OurStory');
    })->name('our-story');

    // Halaman legal: syarat, privasi, garansi.
    Route::get('/terms', fn () => Inertia::render('Sketch/Legal', ['kind' => 'terms']))->name('terms');
    Route::get('/privacy', fn () => Inertia::render('Sketch/Legal', ['kind' => 'privacy']))->name('privacy');
    Route::get('/warranty', fn () => Inertia::render('Sketch/Legal', ['kind' => 'warranty']))->name('warranty');
});

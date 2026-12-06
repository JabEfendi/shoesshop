<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Support\SketchCatalog;

$catalog = SketchCatalog::catalog();
$MODELS = $catalog['models'];
$CUSTOM_ELEMENTS = $catalog['elements'];
$SIZES = $catalog['sizes'] ?? [39, 40, 41, 42, 43, 44, 45];
$HIGHLIGHTS = $catalog['highlights'] ?? [];
$SIZE_CHART = $catalog['size_chart'] ?? [];
$LEAD_TIME = $catalog['lead_time'] ?? '+/- 7 hari';
$LEAD_TIME_NOTE = $catalog['lead_time_note'] ?? '+/- 7 hari kerja';

Route::middleware('inertia')->prefix('sketch')->name('sketch.')->group(function () use ($MODELS, $CUSTOM_ELEMENTS, $SIZES, $HIGHLIGHTS, $SIZE_CHART, $LEAD_TIME, $LEAD_TIME_NOTE) {
    Route::get('/', function () {
        return Inertia::location(route('sketch.home'));
    })->name('index');

    Route::get('/home', function () use ($MODELS) {
        return Inertia::render('Sketch/Home', [
            'models' => $MODELS,
        ]);
    })->name('home');

    Route::get('/home-v2', function () use ($MODELS) {
        return Inertia::render('Sketch/HomeV2', [
            'models' => $MODELS,
        ]);
    })->name('home-v2');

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

    Route::get('/custom', function () use ($MODELS) {
        return Inertia::render('Sketch/ChooseModel', [
            'models' => $MODELS,
        ]);
    })->name('choose-model');

    Route::get('/custom/{slug}', function ($slug) use ($MODELS, $CUSTOM_ELEMENTS) {
        $m = collect($MODELS)->firstWhere('slug', $slug);
        abort_unless($m, 404);

        return Inertia::render('Sketch/Customizer', [
            'model' => [...$m, 'custom_elements' => SketchCatalog::elementsFor($slug)],
            'elements' => array_values(array_filter($CUSTOM_ELEMENTS, fn ($element) => in_array($element['slug'], SketchCatalog::elementsFor($slug), true))),
        ]);
    })->name('customizer');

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

    Route::get('/sizing', function () use ($SIZE_CHART) {
        return Inertia::render('Sketch/Sizing', [
            'chart' => $SIZE_CHART,
            'next_url' => route('sketch.cart'),
        ]);
    })->name('sizing');

    Route::get('/our-story', function () {
        return Inertia::render('Sketch/OurStory');
    })->name('our-story');

    Route::get('/terms', fn () => Inertia::render('Sketch/Legal', ['kind' => 'terms']))->name('terms');
    Route::get('/privacy', fn () => Inertia::render('Sketch/Legal', ['kind' => 'privacy']))->name('privacy');
    Route::get('/warranty', fn () => Inertia::render('Sketch/Legal', ['kind' => 'warranty']))->name('warranty');
});

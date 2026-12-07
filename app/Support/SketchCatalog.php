<?php

/**
 * app/Support/SketchCatalog.php
 * Pembaca katalog produk dari resources/data/catalog.json: daftar model,
 * opsi kustomisasi, dan pembentuk line item preset/custom untuk keranjang.
 */

namespace App\Support;

/**
 * Akses data katalog sepatu (statik, di-cache per request).
 */
class SketchCatalog
{
    /** Cache katalog dalam memori agar file hanya dibaca sekali per request. */
    private static ?array $catalog = null;

    /**
     * Muat seluruh isi catalog.json (sekali per request) dan validasi
     * struktur minimalnya; lempar exception bila katalog tidak valid.
     *
     * @return array<string,mixed>
     */
    public static function catalog(): array
    {
        if (self::$catalog !== null) {
            return self::$catalog;
        }

        $path = resource_path('data/catalog.json');
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($data) || ! isset($data['models'])) {
            throw new \RuntimeException('Katalog produk tidak valid: resources/data/catalog.json.');
        }

        return self::$catalog = $data;
    }

    /**
     * Daftar model sepatu sebagai map slug => data model.
     *
     * @return array<string, array<string,mixed>>
     */
    public static function models(): array
    {
        return collect(self::catalog()['models'])
            ->mapWithKeys(fn (array $model) => [$model['slug'] => $model])
            ->all();
    }

    /**
     * Daftar kategori kustomisasi beserta pilihan harganya dari katalog.
     *
     * @return array<string, list<array<string,mixed>>>
     */
    public static function options(): array
    {
        return self::catalog()['customization_options'] ?? [];
    }

    /**
     * Slug elemen kustomisasi yang berlaku untuk satu model sepatu.
     *
     * @return list<string>
     */
    public static function elementsFor(string $slug): array
    {
        return self::catalog()['model_elements'][$slug] ?? [];
    }

    /**
     * Cari satu model berdasarkan slug atau slug preview; null bila tidak ada.
     *
     * @return array<string,mixed>|null
     */
    public static function find(string $slug): ?array
    {
        return collect(self::catalog()['models'])->firstWhere('slug', $slug)
            ?? collect(self::catalog()['models'])->first(fn (array $model) => ($model['previewSlug'] ?? null) === $slug);
    }

    /**
     * Ambil model atau batalkan request dengan 404 bila slug tidak ditemukan.
     *
     * @return array<string,mixed>
     */
    public static function model(string $slug): array
    {
        $model = self::find($slug);

        abort_unless($model, 404);

        return $model;
    }

    /**
     * Susun satu baris keranjang untuk sepatu custom: hitung add-on tiap
     * pilihan, buat signature desain, dan kembalikan data line item siap disimpan.
     *
     * @param array<string,int> $selection indeks pilihan per kategori
     * @param array<string,mixed> $fit
     * @return array<string,mixed>
     */
    public static function customLine(string $slug, array $selection, int $size, array $fit = []): array
    {
        $model = self::model($slug);
        $chosen = [];
        $addOns = 0;

        foreach (self::options() as $element => $options) {
            if (! in_array($element, self::elementsFor($slug), true)) continue;
            $index = (int) ($selection[$element] ?? 0);
            abort_if(! isset($options[$index]), 422, 'Pilihan kustomisasi tidak valid.');
            $option = $options[$index];
            $chosen[$element] = $option['n'];
            $addOns += $option['p'];
        }

        $configuration = ['model' => $slug, 'options' => $chosen, 'fit' => $fit];
        $signature = hash('sha256', json_encode(['model' => $slug, 'options' => $chosen], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return [
            'id' => 'custom-'.$signature.'-size-'.$size,
            'design_signature' => $signature,
            'type' => 'custom',
            'model_slug' => $slug,
            'name' => 'Custom '.$model['name'],
            'variant_summary' => implode(' + ', $chosen),
            'configuration' => $configuration,
            'size' => $size,
            'qty' => 1,
            'base_price' => $model['price'],
            'add_ons' => $addOns,
            'unit_total' => $model['price'] + $addOns,
        ];
    }

    /**
     * Susun satu baris keranjang untuk sepatu preset (tanpa kustomisasi),
     * sehingga harganya persis harga dasar model.
     *
     * @return array<string,mixed>
     */
    public static function presetLine(string $slug, int $size): array
    {
        $model = self::model($slug);

        return [
            'id' => 'preset-'.$slug.'-size-'.$size,
            'design_signature' => null,
            'type' => 'preset',
            'model_slug' => $slug,
            'name' => $model['name'].' (Preset)',
            'variant_summary' => 'Classic Edition',
            'configuration' => [],
            'size' => $size,
            'qty' => 1,
            'base_price' => $model['price'],
            'add_ons' => 0,
            'unit_total' => $model['price'],
        ];
    }

    /**
     * Props halaman Product/Show (configurator 3D) dari katalog JSON.
     * Dipakai saat DB belum punya baris untuk slug tersebut.
     */
    public static function configuratorPayload(string $slug): array
    {
        $model = self::model($slug);
        $modelSlug = $model['slug'];
        $data = self::catalog();

        $categoryByElement = [
            'kulit' => 'material_upper',
            'outsole' => 'sole',
            'insole' => 'insole',
            'tali' => 'laces',
            'eyelet' => 'hardware',
            'benang-kulit' => 'stitching',
            'benang-outsole' => 'stitching',
        ];

        $meshByElement = [
            'kulit' => 'mesh_upper',
            'outsole' => 'mesh_sole',
            'insole' => 'mesh_insole',
            'tali' => 'mesh_laces',
            'eyelet' => 'mesh_hardware',
            'benang-kulit' => 'mesh_stitching',
            'benang-outsole' => 'mesh_stitching',
        ];

        $categoryLabels = [
            'material_upper' => 'Kulit Upper',
            'sole' => 'Sol Luar',
            'insole' => 'Sol Dalam',
            'laces' => 'Tali Sepatu',
            'hardware' => 'Aksesoris Logam',
            'stitching' => 'Warna Jahitan',
        ];

        $options = [];

        foreach (self::elementsFor($modelSlug) as $elementSlug) {
            $category = $categoryByElement[$elementSlug] ?? null;
            $element = collect($data['elements'] ?? [])->firstWhere('slug', $elementSlug);

            if (! $category || ! $element) {
                continue;
            }

            $options[$category] = $options[$category] ?? [];

            foreach ($element['defaults'] ?? [] as $index => $choice) {
                $options[$category][] = [
                    'id' => $elementSlug.'-'.$index,
                    'name' => $elementSlug.'-'.$index,
                    'display_name' => $choice['n'] ?? '',
                    'mesh_target' => $meshByElement[$elementSlug] ?? ('mesh_'.$category),
                    'price_addition' => (int) ($choice['p'] ?? 0),
                    'hex_color' => $choice['c'] ?? null,
                    'is_default' => count($options[$category]) === 0,
                ];
            }
        }

        return [
            'product' => [
                'id' => $modelSlug,
                'slug' => $model['previewSlug'] ?? $modelSlug,
                'name' => $model['name'],
                'description' => $model['desc'] ?? null,
                'base_price' => (int) $model['price'],
                'thumbnail' => $model['image'] ?? null,
                'glb_model_path' => $model['glb'] ?? null,
            ],
            'category_labels' => $categoryLabels,
            'customization_options' => $options,
        ];
    }
}

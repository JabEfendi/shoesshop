<?php

namespace App\Http\Controllers;

use App\Support\SketchCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request): Response|JsonResponse
    {
        $items = array_values($request->session()->get('cart.items', []));
        $payload = ['items' => $items, 'subtotal' => $this->subtotal($items)];

        // SPA statis mengambil isi keranjang lewat jalur JSON.
        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Sketch/Cart', $payload);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:preset,custom'],
            'model_slug' => ['required', 'string', 'max:80'],
            'size' => ['required', 'integer', 'between:39,45'],
            'selection' => ['nullable', 'array', 'max:20'],
            'fit' => ['nullable', 'array'],
            'fit.left_length' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fit.right_length' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fit.left_width' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fit.right_width' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fit.notes' => ['nullable', 'string', 'max:500'],
            'foot_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        // Hanya field fit yang dikenal yang disimpan. Path foto tidak boleh
        // datang dari client; path asli hanya diisi dari file yang diunggah.
        $fit = Arr::only(is_array($data['fit'] ?? null) ? $data['fit'] : [], [
            'left_length', 'right_length', 'left_width', 'right_width', 'notes',
        ]);

        if ($request->hasFile('foot_photo')) {
            // Foto kaki bersifat privat; wajib login agar tidak bisa dipakai
            // untuk menjejali disk tanpa akun.
            if (! $request->user()) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'message' => 'Silakan masuk untuk mengunggah foto kaki.',
                        'errors' => ['foot_photo' => ['Silakan masuk untuk mengunggah foto kaki.']],
                    ], 422);
                }

                return back()->withErrors(['foot_photo' => 'Silakan masuk untuk mengunggah foto kaki.'])->withInput();
            }

            $fit['foot_photo_path'] = $request->file('foot_photo')->store('foot-measurements', 'local');
        }

        $data['fit'] = $fit;

        $item = $data['type'] === 'custom'
            ? SketchCatalog::customLine($data['model_slug'], $data['selection'] ?? [], $data['size'], $fit)
            : SketchCatalog::presetLine($data['model_slug'], $data['size']);

        $cart = $request->session()->get('cart.items', []);
        if (isset($cart[$item['id']])) {
            $cart[$item['id']]['qty'] = min(10, $cart[$item['id']]['qty'] + 1);
        } else {
            $cart[$item['id']] = $item;
        }
        $request->session()->put('cart.items', $cart);

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Produk ditambahkan ke keranjang.',
                'items' => array_values($cart),
                'subtotal' => $this->subtotal($cart),
            ]);
        }

        return redirect()->route('sketch.cart')->with('success', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, string $item)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'between:1,10']]);
        $cart = $request->session()->get('cart.items', []);
        abort_unless(isset($cart[$item]), 404);
        $cart[$item]['qty'] = $data['qty'];
        $request->session()->put('cart.items', $cart);

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Jumlah diperbarui.',
                'items' => array_values($cart),
                'subtotal' => $this->subtotal($cart),
            ]);
        }

        return back();
    }

    public function destroy(Request $request, string $item)
    {
        $cart = $request->session()->get('cart.items', []);
        unset($cart[$item]);
        $request->session()->put('cart.items', $cart);

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Produk dihapus dari keranjang.',
                'items' => array_values($cart),
                'subtotal' => $this->subtotal($cart),
            ]);
        }

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }

    private function subtotal(array $items): int
    {
        return array_sum(array_map(fn (array $item) => $item['unit_total'] * $item['qty'], $items));
    }
}

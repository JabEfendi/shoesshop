<?php

/**
 * app/Http/Controllers/CartController.php
 *
 * Mengelola keranjang belanja yang disimpan di session: menampilkan isi,
 * menambah item (preset/kustom), mengubah jumlah, dan menghapus item.
 * Mendukung respons JSON untuk SPA maupun redirect Inertia.
 */

namespace App\Http\Controllers;

use App\Support\SketchCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Menangani operasi keranjang belanja berbasis session.
 */
class CartController extends Controller
{
    /**
     * Menampilkan isi keranjang beserta subtotal.
     * Mengembalikan JSON untuk SPA statis atau halaman Inertia Sketch/Cart.
     *
     * @param  Request  $request  Permintaan pembaca keranjang.
     * @return Response|JsonResponse
     */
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

    /**
     * Menambahkan produk (preset atau kustom) ke keranjang.
     * Menyimpan data fit, mengunggah foto kaki (wajib login), lalu menulis ke session.
     *
     * @param  Request  $request  Data produk, ukuran, seleksi kustom, fit, dan foto.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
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

    /**
     * Mengubah jumlah (qty) sebuah item keranjang pada session.
     * Mengembalikan isi keranjang terbaru dalam JSON atau kembali ke halaman sebelumnya.
     *
     * @param  Request  $request  Berisi qty baru.
     * @param  string  $item  ID item keranjang yang diubah.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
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

    /**
     * Menghapus sebuah item dari keranjang pada session.
     * Mengembalikan isi keranjang terbaru dalam JSON atau redirect.
     *
     * @param  Request  $request  Permintaan penghapusan.
     * @param  string  $item  ID item keranjang yang dihapus.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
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

    /**
     * Menghitung subtotal keranjang dari total unit tiap item dikali qty.
     *
     * @param  array  $items  Daftar item keranjang.
     * @return int Subtotal harga.
     */
    private function subtotal(array $items): int
    {
        return array_sum(array_map(fn (array $item) => $item['unit_total'] * $item['qty'], $items));
    }
}

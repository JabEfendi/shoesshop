<?php

/**
 * app/Http/Controllers/Admin/ProductController.php
 *
 * CRUD produk untuk admin: daftar dengan pencarian & paginasi, pembuatan,
 * pembaruan, dan penghapusan produk.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola data produk dari panel admin.
 */
class ProductController extends Controller
{
    /**
     * Menampilkan daftar produk terpaginasi dengan pencarian nama/slug.
     *
     * @param  Request  $request  Permintaan berisi kata kunci pencarian q.
     * @return Response|JsonResponse
     */
    public function index(Request $request): Response|JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")))
            ->orderBy('slug')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Product $product) => $this->payload($product));

        $data = [
            'products' => $products->items(),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
                'total' => $products->total(),
            ],
            'filters' => ['q' => $search],
            'me' => $request->user()?->only('id', 'name', 'email'),
        ];

        if ($request->wantsJson()) {
            return response()->json($data);
        }

        return Inertia::render('Admin/Products', $data);
    }

    /**
     * Membuat produk baru setelah validasi data.
     *
     * @param  Request  $request  Data produk baru.
     * @return JsonResponse|RedirectResponse
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->validateProduct($request);
        $product = Product::create($data);

        return $this->done($request, 'Produk dibuat.', $product);
    }

    /**
     * Memperbarui data produk yang ada setelah validasi.
     *
     * @param  Request  $request  Data produk baru.
     * @param  Product  $product  Produk yang diperbarui.
     * @return JsonResponse|RedirectResponse
     */
    public function update(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $data = $this->validateProduct($request, $product);
        $product->update($data);

        return $this->done($request, 'Produk diperbarui.', $product);
    }

    /**
     * Menghapus produk dari database.
     *
     * @param  Request  $request  Permintaan penghapusan.
     * @param  Product  $product  Produk yang dihapus.
     * @return JsonResponse|RedirectResponse
     */
    public function destroy(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $product->delete();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Produk dihapus.']);
        }

        return back()->with('success', 'Produk dihapus.');
    }

    /**
     * Memvalidasi data produk (slug unik, harga, dst.) untuk create/update.
     *
     * @param  Request  $request  Data produk yang dikirim.
     * @param  Product|null  $product  Produk existing (untuk abaikan slug miliknya saat update).
     * @return array Data produk tervalidasi.
     */
    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'slug' => [
                'required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($product?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'base_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'weight_grams' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'thumbnail' => ['nullable', 'string', 'max:255'],
            'glb_model_path' => ['nullable', 'string', 'max:255'],
            'published' => ['boolean'],
        ]);

        $data['published'] = $request->boolean('published');

        return $data;
    }

    /**
     * Menyusun array ringkasan data produk untuk payload Inertia/JSON.
     *
     * @param  Product  $product  Produk yang datanya diambil.
     * @return array Data produk ringkas.
     */
    private function payload(Product $product): array
    {
        return [
            'id' => $product->id,
            'slug' => $product->slug,
            'name' => $product->name,
            'description' => $product->description,
            'base_price' => (int) $product->base_price,
            'weight_grams' => (int) $product->weight_grams,
            'thumbnail' => $product->thumbnail,
            'glb_model_path' => $product->glb_model_path,
            'published' => (bool) $product->published,
            'updated_at' => $product->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Mengemas respons sukses operasi produk dalam bentuk JSON (dengan data
     * produk terbaru) atau redirect.
     *
     * @param  Request  $request  Permintaan asal.
     * @param  string  $message  Pesan sukses yang ditampilkan.
     * @param  Product  $product  Produk terkait operasi.
     * @return JsonResponse|RedirectResponse
     */
    private function done(Request $request, string $message, Product $product): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'product' => $this->payload($product->fresh())]);
        }

        return back()->with('success', $message);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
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

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->validateProduct($request);
        $product = Product::create($data);

        return $this->done($request, 'Produk dibuat.', $product);
    }

    public function update(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $data = $this->validateProduct($request, $product);
        $product->update($data);

        return $this->done($request, 'Produk diperbarui.', $product);
    }

    public function destroy(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $product->delete();

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Produk dihapus.']);
        }

        return back()->with('success', 'Produk dihapus.');
    }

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

    private function done(Request $request, string $message, Product $product): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'product' => $this->payload($product->fresh())]);
        }

        return back()->with('success', $message);
    }
}

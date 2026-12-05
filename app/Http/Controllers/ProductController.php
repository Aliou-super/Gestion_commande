<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use App\Support\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $categoryId = $request->integer('category_id');
        $stockFilter = $request->string('stock')->value();

        $products = Product::query()
            ->with('categories')
            ->search($search)
            ->when($categoryId, fn ($query) => $query->whereHas('categories', fn ($q) => $q->where('categories.id', $categoryId)))
            ->when($stockFilter === 'low', fn ($query) => $query->lowStock()->where('stock', '>', 0))
            ->when($stockFilter === 'out', fn ($query) => $query->where('stock', 0))
            ->when($request->string('active')->value() === '0', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(),
            'search' => $search,
            'categoryId' => $categoryId,
            'stockFilter' => $stockFilter,
            'stats' => [
                'total' => Product::query()->count(),
                'active' => Product::query()->where('is_active', true)->count(),
                'low' => Product::query()->lowStock()->where('stock', '>', 0)->count(),
                'out' => Product::query()->where('stock', 0)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('products.create', [
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProductRequest $request, StockService $stockService): RedirectResponse
    {
        $validated = $request->validated();
        $categoryIds = $validated['categories'];

        $data = collect($validated)->except(['categories', 'image', 'initial_stock'])->all();
        $data['reference'] = filled($data['reference'] ?? null) ? $data['reference'] : $this->generateReference();
        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['stock'] = 0;
        $data['stock_alert'] = $data['stock_alert'] ?? 5;
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image'] = ImageUploader::store($request->file('image'), 'images/products');
        }

        $product = DB::transaction(function () use ($data, $categoryIds, $stockService, $request) {
            $product = Product::create($data);
            $product->categories()->sync($categoryIds);
            $stockService->initial($product, (int) $request->input('initial_stock', 0), $request->user());

            return $product;
        });

        return redirect()->route('products.show', $product)->with('success', 'Produit créé avec succès.');
    }

    public function show(Product $product): View
    {
        $product->load(['categories', 'stockMovements.user', 'orderItems.order.client']);

        return view('products.show', [
            'product' => $product,
            'soldQuantity' => $product->orderItems->sum('quantity'),
            'soldRevenue' => $product->orderItems->sum('line_total'),
        ]);
    }

    public function edit(Product $product): View
    {
        $product->load('categories');

        return view('products.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $oldImage = $product->image;

        $data = collect($validated)->except(['categories', 'image'])->all();
        $data['reference'] = filled($data['reference'] ?? null) ? $data['reference'] : $product->reference;
        $data['slug'] = $this->uniqueSlug($data['name'], $product->id);
        $data['stock_alert'] = $data['stock_alert'] ?? 5;
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            $data['image'] = ImageUploader::store($request->file('image'), 'images/products');
        }

        DB::transaction(function () use ($product, $data, $validated) {
            $product->update($data);
            $product->categories()->sync($validated['categories']);
        });

        if (isset($data['image'])) {
            ImageUploader::delete($oldImage);
        }

        return redirect()->route('products.show', $product)->with('success', 'Produit mis à jour avec succès.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return back()->with('error', 'Ce produit ne peut pas être supprimé car il figure dans des commandes. Archivez-le en le désactivant.');
        }

        $product->update(['is_active' => false]);
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produit supprimé. Son historique de stock reste conservé.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'produit';
        $slug = $base;
        $counter = 2;

        while (Product::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    private function generateReference(): string
    {
        do {
            $reference = 'PRD-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        } while (Product::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }
}

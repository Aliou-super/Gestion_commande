<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogueController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $categoryId = $request->integer('category_id');
        $sort = $request->string('sort')->value();

        $products = Product::query()
            ->active()
            ->with('categories')
            ->search($search)
            ->when($categoryId, fn ($query) => $query->whereHas(
                'categories',
                fn ($q) => $q->where('categories.id', $categoryId)
            ))
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('price'))
            ->when($sort === 'name', fn ($query) => $query->orderBy('name'))
            ->when(! in_array($sort, ['price_asc', 'price_desc', 'name'], true), fn ($query) => $query->latest('id'))
            ->paginate(12)
            ->withQueryString();

        return view('catalogue.index', [
            'products' => $products,
            'categories' => Category::query()->active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->orderBy('name')->get(),
            'search' => $search,
            'categoryId' => $categoryId,
            'sort' => $sort,
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load('categories');

        $related = Product::query()
            ->active()
            ->whereKeyNot($product->id)
            ->whereHas('categories', fn ($query) => $query->whereIn('categories.id', $product->categories->pluck('id')))
            ->with('categories')
            ->limit(3)
            ->get();

        return view('catalogue.show', [
            'product' => $product,
            'related' => $related,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Http\Requests\AdjustStockRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        $productId = $request->integer('product_id');
        $type = $request->string('type')->value();
        $dateFrom = $request->date('date_from');
        $dateTo = $request->date('date_to');

        $movements = StockMovement::query()
            ->with(['product', 'user', 'order'])
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('created_at', '<=', $dateTo))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('stock.index', [
            'movements' => $movements,
            'products' => Product::query()->orderBy('name')->get(),
            'types' => StockMovementType::options(),
            'productId' => $productId,
            'type' => $type,
            'dateFrom' => $dateFrom?->toDateString(),
            'dateTo' => $dateTo?->toDateString(),
            'stats' => [
                'movements' => StockMovement::query()->count(),
                'entries' => (int) StockMovement::query()->where('quantity', '>', 0)->sum('quantity'),
                'exits' => abs((int) StockMovement::query()->where('quantity', '<', 0)->sum('quantity')),
                'alerts' => Product::query()->active()->lowStock()->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('stock.create', [
            'products' => Product::query()->orderBy('name')->get(),
            'types' => [
                StockMovementType::In->value => StockMovementType::In->label(),
                StockMovementType::Out->value => StockMovementType::Out->label(),
                StockMovementType::Adjustment->value => StockMovementType::Adjustment->label(),
            ],
            'selectedProduct' => $request->integer('product_id'),
        ]);
    }

    public function store(AdjustStockRequest $request, StockService $stockService): RedirectResponse
    {
        $product = Product::query()->findOrFail($request->integer('product_id'));
        $movement = $stockService->adjust($product, $request->validated(), $request->user());

        return redirect()->route('stock.index', ['product_id' => $product->id])
            ->with('success', 'Mouvement enregistré : stock de « '.$product->name.' » passé de '
                .$movement->stock_before.' à '.$movement->stock_after.'.');
    }
}

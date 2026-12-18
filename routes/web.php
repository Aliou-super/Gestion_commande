<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MyOrderController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StockMovementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    $products = \App\Models\Product::query()
        ->where('is_active', true)
        ->with('categories')
        ->latest()
        ->take(12)
        ->get();

    $categories = \App\Models\Category::query()
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    return view('home', compact('products', 'categories'));
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/coordonnees', [ProfileController::class, 'updateClient'])->name('profile.client');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Espace client : catalogue, panier, commandes et paiements personnels.
    Route::get('/catalogue', [CatalogueController::class, 'index'])->name('catalogue.index');
    Route::get('/catalogue/{product}', [CatalogueController::class, 'show'])
        ->whereNumber('product')->name('catalogue.show');

    Route::get('/panier', [CartController::class, 'index'])->name('cart.index');
    Route::post('/panier/ajouter', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/panier/{product}', [CartController::class, 'update'])
        ->whereNumber('product')->name('cart.update');
    Route::delete('/panier/{product}', [CartController::class, 'remove'])
        ->whereNumber('product')->name('cart.remove');
    Route::post('/panier/commander', [CartController::class, 'checkout'])->name('cart.checkout');

    Route::get('/mes-commandes', [MyOrderController::class, 'index'])->name('my-orders.index');
    Route::get('/mes-commandes/{order}', [MyOrderController::class, 'show'])
        ->whereNumber('order')->name('my-orders.show');
    Route::post('/mes-commandes/{order}/annuler', [MyOrderController::class, 'cancel'])
        ->whereNumber('order')->name('my-orders.cancel');
    Route::post('/mes-commandes/{order}/paiement', [PaymentController::class, 'pay'])
        ->whereNumber('order')->name('my-orders.pay');
    Route::get('/mes-paiements', [PaymentController::class, 'mine'])->name('my-payments.index');

    Route::get('/orders/{order}/facture', [OrderController::class, 'invoice'])
        ->whereNumber('order')->name('orders.invoice');
});

// Administration : produits, catégories, stock et suivi logistique.
Route::middleware(['auth', 'admin'])->group(function () {
    Route::resource('categories', CategoryController::class);
    Route::resource('products', ProductController::class);

    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/{client}', [ClientController::class, 'show'])
        ->whereNumber('client')->name('clients.show');
    Route::delete('/clients/{client}', [ClientController::class, 'destroy'])
        ->whereNumber('client')->name('clients.destroy');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->whereNumber('order')->name('orders.show');
    Route::post('/orders/{order}/confirm', [OrderController::class, 'confirm'])->name('orders.confirm');
    Route::post('/orders/{order}/advance', [OrderController::class, 'advance'])->name('orders.advance');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/refund', [PaymentController::class, 'refund'])->name('orders.refund');

    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');

    Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock.index');
    Route::get('/stock-movements/create', [StockMovementController::class, 'create'])->name('stock.create');
    Route::post('/stock-movements', [StockMovementController::class, 'store'])->name('stock.store');
});

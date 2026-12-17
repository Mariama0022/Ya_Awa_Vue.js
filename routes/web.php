<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\OrderTrackingController;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Données de secours fiables si la base de données est vide ou en cours de configuration
$storeInfo = [
    'name' => 'Teranga Market',
    'slogan' => 'Le marché du quartier, à votre rythme.',
    'logo' => '/logo.svg',
    'location' => 'Castors · Dakar · Démonstration',
    'phone' => '+221 77 000 00 00',
    'description' => 'Du riz pour le ceebu jën, du bissap à partager… Retrouvez vos essentiels chez Awa, avec toute la teranga.',
];

/*
|--------------------------------------------------------------------------
| Routes API pour la vitrine Teranga Market
|--------------------------------------------------------------------------
*/
Route::prefix('api')->group(function () use ($storeInfo) {
    Route::post('/order-tracking', OrderTrackingController::class)
        ->middleware('throttle:5,1');

    Route::get('/auth/me', [AdminAuthController::class, 'current'])
        ->middleware('throttle:30,1');
    Route::post('/auth/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:5,1');
    Route::post('/auth/logout', [AdminAuthController::class, 'logout'])
        ->middleware(['auth', 'can:admin', 'throttle:10,1']);

    Route::get('/store', function () use ($storeInfo) {
        return response()->json(array_merge($storeInfo, [
            'name' => StoreSetting::getValue('storeName', $storeInfo['name']),
            'currency' => StoreSetting::getValue('currency', 'FCFA'),
            'lowStockThreshold' => StoreSetting::getValue('lowStockThreshold', 5),
        ]));
    });

    Route::get('/categories', function () {
        try {
            $categories = Category::withCount([
                'products' => fn ($query) => $query->where('active', true),
            ])->get();
            if ($categories->isNotEmpty()) {
                return response()->json($categories);
            }
        } catch (Throwable $e) {
            // Fallback si la table n'est pas encore migrée
        }

        return response()->json([
            ['id' => 1, 'name' => 'Céréales', 'color' => '#b98a38', 'image' => '/images/cereales.svg', 'products_count' => 4],
            ['id' => 2, 'name' => 'Légumes', 'color' => '#468060', 'image' => '/images/legumes.svg', 'products_count' => 4],
            ['id' => 3, 'name' => 'Épicerie', 'color' => '#b65c3a', 'image' => '/images/epicerie.svg', 'products_count' => 4],
            ['id' => 4, 'name' => 'Poisson', 'color' => '#477d87', 'image' => '/images/poisson.svg', 'products_count' => 4],
            ['id' => 5, 'name' => 'Saveurs locales', 'color' => '#956687', 'image' => '/images/local.svg', 'products_count' => 3],
        ]);
    });

    Route::get('/products', function (Request $request) {
        try {
            $query = Product::with('category')->where('active', true);

            if ($request->filled('category_id')) {
                $query->where('category_id', $request->query('category_id'));
            }

            if ($request->filled('featured')) {
                $query->where('featured', filter_var($request->query('featured'), FILTER_VALIDATE_BOOLEAN));
            }

            $products = $query->get();
            if ($products->isNotEmpty()) {
                return response()->json($products);
            }
        } catch (Throwable $e) {
            // Fallback
        }

        return response()->json([]);
    });

    Route::get('/products/{id}', function ($id) {
        try {
            $product = Product::with('category')->where('active', true)->find($id);
            if ($product) {
                return response()->json($product);
            }
        } catch (Throwable $e) {
            // Fallback
        }

        return response()->json([
            'message' => 'Produit introuvable.',
        ], 404);
    });
});

Route::redirect('/categories/cereales.html', '/boutique?category=1#catalogue', 301);
Route::redirect('/categories/legumes.html', '/boutique?category=2#catalogue', 301);
Route::redirect('/categories/epicerie.html', '/boutique?category=3#catalogue', 301);
Route::redirect('/categories/poisson.html', '/boutique?category=4#catalogue', 301);
Route::redirect('/categories/saveurs-locales.html', '/boutique?category=5#catalogue', 301);

/*
|--------------------------------------------------------------------------
| Application Vue Router
|--------------------------------------------------------------------------
| Toutes les URL de la SPA renvoient le même point d'entrée Blade.
*/
Route::view('/{any?}', 'app')
    ->where('any', '(?!api(?:/|$)).*')
    ->name('app');

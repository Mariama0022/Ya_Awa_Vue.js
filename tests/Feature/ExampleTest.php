<?php

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;

test('serves storefront and product deep links', function () {
    $this->get('/')->assertOk();
    $this->get('/boutique')->assertOk();
    $this->get('/produits/1')->assertOk();
    $this->get('/produit/1')->assertOk();
    $this->get('/suivre')->assertOk();
    $this->get('/admin')->assertOk();
});

test('permanently redirects legacy category pages to Vue category filters', function () {
    $redirects = [
        '/categories/cereales.html' => '/boutique?category=1#catalogue',
        '/categories/legumes.html' => '/boutique?category=2#catalogue',
        '/categories/epicerie.html' => '/boutique?category=3#catalogue',
        '/categories/poisson.html' => '/boutique?category=4#catalogue',
        '/categories/saveurs-locales.html' => '/boutique?category=5#catalogue',
    ];

    foreach ($redirects as $legacyPath => $destination) {
        $this->get($legacyPath)
            ->assertStatus(301)
            ->assertRedirect($destination);
    }
});

test('serves store settings from the seeded database', function () {
    $this->seed(DatabaseSeeder::class);

    $this->getJson('/api/store')
        ->assertOk()
        ->assertJsonPath('name', 'Teranga Market')
        ->assertJsonPath('currency', 'FCFA')
        ->assertJsonPath('lowStockThreshold', 5);
});

test('only active products are listed and available by id', function () {
    $category = Category::create([
        'name' => 'Céréales',
        'color' => '#b98a38',
        'image' => '/images/cereales.svg',
    ]);

    $productData = [
        'name' => 'Riz local',
        'category_id' => $category->id,
        'price' => 1200,
        'sale_price' => null,
        'stock' => 8,
        'unit' => 'kg',
        'origin' => 'Sénégal',
        'description' => 'Riz local de démonstration.',
        'image' => '/images/riz.svg',
        'featured' => false,
    ];

    $activeProduct = Product::create([...$productData, 'active' => true]);
    $inactiveProduct = Product::create([
        ...$productData,
        'name' => 'Produit masqué',
        'active' => false,
    ]);

    $this->getJson('/api/products')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $activeProduct->id);

    $this->getJson("/api/products/{$activeProduct->id}")
        ->assertOk()
        ->assertJsonPath('id', $activeProduct->id);

    $this->getJson("/api/products/{$inactiveProduct->id}")
        ->assertNotFound();

    $this->getJson('/api/products/9999')
        ->assertNotFound();

    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonPath('0.products_count', 1);
});

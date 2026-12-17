<?php

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Promotion;
use App\Models\StoreSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('seeds demo users, catalogue, promotions, zones and linked orders idempotently', function () {
    $this->seed(DatabaseSeeder::class);

    expect(DB::table('users')->where('email', 'demo.user@teranga.test')->exists())->toBeTrue();

    $demoUser = DB::table('users')->where('email', 'demo.user@teranga.test')->first();
    $originalPasswordHash = $demoUser->password;

    expect(Hash::check('demo-password', $originalPasswordHash))->toBeTrue();

    expect(DB::table('users')->count())->toBe(11)
        ->and(DB::table('categories')->count())->toBe(5)
        ->and(DB::table('products')->count())->toBe(20)
        ->and(DB::table('delivery_zones')->count())->toBe(5)
        ->and(DB::table('promotions')->count())->toBe(3)
        ->and(DB::table('store_settings')->count())->toBe(3)
        ->and(DB::table('orders')->count())->toBe(10)
        ->and(DB::table('order_items')->count())->toBe(10)
        ->and(DB::table('orders')->whereNull('user_id')->count())->toBe(0);

    $statuses = DB::table('orders')
        ->pluck('statut')
        ->unique()
        ->sort()
        ->values()
        ->all();

    expect($statuses)->toBe([
        'annulee',
        'en_attente',
        'en_cours',
        'en_preparation',
        'livree',
        'terminee',
    ]);

    $order = Order::with('user')->where('reference', 'TM-DEMO-001')->firstOrFail();

    expect($order->user->name)->toBe('Client Démo 01')
        ->and($order->user->phone)->toBe('000000001')
        ->and($order->created_at->format('Y-m-d H:i:s'))->toBe('2026-10-01 10:00:00');

    $this->seed(DatabaseSeeder::class);

    expect(DB::table('users')->where('email', 'demo.user@teranga.test')->value('password'))
        ->toBe($originalPasswordHash)
        ->and(DB::table('users')->count())->toBe(11)
        ->and(DB::table('orders')->count())->toBe(10)
        ->and(DB::table('order_items')->count())->toBe(10)
        ->and(DB::table('store_settings')->count())->toBe(3)
        ->and(DB::table('orders')->whereNull('user_id')->count())->toBe(0);

    expect(StoreSetting::getValue('storeName'))->toBe('Teranga Market')
        ->and(StoreSetting::getValue('currency'))->toBe('FCFA')
        ->and(Promotion::query()->valid()->count())->toBe(1);

    $orderItem = OrderItem::with('product', 'order.user')->firstOrFail();
    expect($orderItem->quantity)->toBeInt()
        ->and($orderItem->product->price)->toBeInt()
        ->and($orderItem->order->user)->not->toBeNull()
        ->and(DeliveryZone::query()->findOrFail(1)->fee)->toBeInt();
});

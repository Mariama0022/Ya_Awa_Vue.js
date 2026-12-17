<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Les statuts attendus dans demo.json et leur valeur normalisée en base.
     *
     * @var array<string, string>
     */
    private const ORDER_STATUSES = [
        'EN_ATTENTE' => 'en_attente',
        'EN_COURS' => 'en_cours',
        'EN_PREPARATION' => 'en_preparation',
        'LIVREE' => 'livree',
        'TERMINEE' => 'terminee',
        'ANNULEE' => 'annulee',
    ];

    /**
     * Importe les données de démonstration depuis database/data/demo.json.
     *
     * @throws JsonException
     */
    public function run(): void
    {
        $json = file_get_contents(database_path('data/demo.json'));

        if ($json === false) {
            throw new RuntimeException('Le fichier database/data/demo.json est introuvable ou illisible.');
        }

        $demo = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $now = now();
        $hasAdminColumn = Schema::hasColumn('users', 'is_admin');
        $fulfillmentModeColumn = match (true) {
            Schema::hasColumn('orders', 'fulfillment_mode') => 'fulfillment_mode',
            Schema::hasColumn('orders', 'fulfillmentMode') => 'fulfillmentMode',
            default => throw new RuntimeException('La colonne de mode de commande est absente de la table orders.'),
        };

        $users = array_map(function (array $user) use ($now, $hasAdminColumn): array {
            $attributes = [
                'name' => $user['name'],
                'phone' => $user['phone'] ?? null,
                'email' => $user['email'],
                'password' => Hash::make($user['password']),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasAdminColumn) {
                $attributes['is_admin'] = (bool) ($user['isAdmin'] ?? false);
            }

            return $attributes;
        }, $demo['users'] ?? []);

        $categories = array_map(fn (array $category): array => [
            'id' => (int) $category['id'],
            'name' => $category['name'],
            'color' => $category['color'],
            'image' => $category['image'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $demo['categories']);

        $products = array_map(fn (array $product): array => [
            'id' => (int) $product['id'],
            'category_id' => (int) $product['categoryId'],
            'name' => $product['name'],
            'description' => $product['description'] ?? null,
            'origin' => $product['origin'] ?? null,
            'unit' => $product['unit'],
            'image' => $product['image'],
            'price' => $product['price'],
            'sale_price' => $product['salePrice'] ?? null,
            'stock' => $product['stock'],
            'active' => $product['active'],
            'featured' => $product['featured'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $demo['products']);

        $deliveryZones = array_map(fn (array $zone): array => [
            'id' => (int) $zone['id'],
            'name' => $zone['name'],
            'fee' => $zone['fee'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $demo['deliveryZones'] ?? []);

        $promotions = array_map(fn (array $promotion): array => [
            'id' => (int) $promotion['id'],
            'code' => $promotion['code'],
            'percentage' => $promotion['percentage'],
            'active' => $promotion['active'],
            'expires_at' => $promotion['expiresAt'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $demo['promotions'] ?? []);

        $settings = [];

        foreach ($demo['settings'] ?? [] as $key => $value) {
            $settings[] = [
                'setting_key' => $key,
                'value' => json_encode($value, JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($users, $categories, $products, $deliveryZones, $promotions, $settings, $demo, $now, $hasAdminColumn, $fulfillmentModeColumn): void {
            if ($users !== []) {
                $userUpdateColumns = ['name', 'phone', 'updated_at'];

                if ($hasAdminColumn) {
                    $userUpdateColumns[] = 'is_admin';
                }

                DB::table('users')->upsert(
                    $users,
                    ['email'],
                    $userUpdateColumns,
                );
            }

            DB::table('categories')->upsert(
                $categories,
                ['id'],
                ['name', 'color', 'image', 'updated_at'],
            );

            DB::table('products')->upsert(
                $products,
                ['id'],
                [
                    'category_id',
                    'name',
                    'description',
                    'origin',
                    'unit',
                    'image',
                    'price',
                    'sale_price',
                    'stock',
                    'active',
                    'featured',
                    'updated_at',
                ],
            );

            if ($deliveryZones !== []) {
                DB::table('delivery_zones')->upsert(
                    $deliveryZones,
                    ['id'],
                    ['name', 'fee', 'updated_at'],
                );
            }

            if ($promotions !== []) {
                DB::table('promotions')->upsert(
                    $promotions,
                    ['id'],
                    ['code', 'percentage', 'active', 'expires_at', 'updated_at'],
                );
            }

            if ($settings !== []) {
                DB::table('store_settings')->upsert(
                    $settings,
                    ['setting_key'],
                    ['value', 'updated_at'],
                );
            }

            $userIdsByEmail = DB::table('users')
                ->whereIn('email', array_column($users, 'email'))
                ->pluck('id', 'email');

            $orders = array_map(function (array $order) use ($userIdsByEmail, $now, $fulfillmentModeColumn): array {
                $status = self::ORDER_STATUSES[$order['status']] ?? null;

                if ($status === null) {
                    throw new RuntimeException("Statut de commande inconnu dans demo.json : {$order['status']}");
                }

                $customer = $order['customer'] ?? [];
                $userEmail = $customer['email'] ?? null;
                $userId = is_string($userEmail) ? $userIdsByEmail->get($userEmail) : null;

                if ($userId === null) {
                    throw new RuntimeException("Aucun utilisateur correspondant à la commande {$order['reference']}.");
                }

                $createdAt = isset($order['createdAt']) ? Carbon::parse($order['createdAt']) : $now;
                $updatedAt = isset($order['updatedAt']) ? Carbon::parse($order['updatedAt']) : $createdAt;
                $fulfillmentMode = match (strtoupper($order['fulfillmentMode'] ?? 'PICKUP')) {
                    'PICKUP' => 'retrait',
                    'DELIVERY' => 'livraison',
                    default => throw new RuntimeException("Mode de retrait/livraison inconnu pour {$order['reference']}"),
                };

                return [
                    'user_id' => $userId,
                    'reference' => $order['reference'],
                    'checkout_token' => (string) Str::uuid(),
                    'delivery_zone_id' => isset($customer['zoneId']) ? (int) $customer['zoneId'] : null,
                    'zone_name' => $customer['zoneName'] ?? null,
                    'adresse' => $customer['address'] ?? null,
                    $fulfillmentModeColumn => $fulfillmentMode,
                    'note' => $order['note'] ?? null,
                    'sub_total' => $order['subtotal'],
                    'discount_percentage' => $order['discount']['percentage'] ?? 0,
                    'discount_amount' => $order['discount']['amount'] ?? 0,
                    'total' => $order['total'],
                    'statut' => $status,
                    'stock_applied' => (bool) ($order['stockApplied'] ?? false),
                    'stock_restored' => (bool) ($order['stockRestored'] ?? false),
                    'canceled_at' => $status === 'annulee' ? $updatedAt : null,
                    'created_at' => $createdAt,
                    'updated_at' => $updatedAt,
                ];
            }, $demo['orders']);

            $orderUpdateColumns = [
                'user_id',
                'delivery_zone_id',
                'zone_name',
                'adresse',
                $fulfillmentModeColumn,
                'note',
                'sub_total',
                'discount_percentage',
                'discount_amount',
                'total',
                'statut',
                'stock_applied',
                'stock_restored',
                'canceled_at',
                'updated_at',
            ];

            DB::table('orders')->upsert(
                $orders,
                ['reference'],
                $orderUpdateColumns,
            );

            $orderIds = DB::table('orders')
                ->whereIn('reference', array_column($orders, 'reference'))
                ->pluck('id', 'reference');

            $orderItems = [];

            foreach ($demo['orders'] as $order) {
                $orderId = $orderIds->get($order['reference']);

                if ($orderId === null) {
                    throw new RuntimeException("La commande {$order['reference']} n'a pas pu être créée.");
                }

                $createdAt = isset($order['createdAt']) ? Carbon::parse($order['createdAt']) : $now;
                $updatedAt = isset($order['updatedAt']) ? Carbon::parse($order['updatedAt']) : $createdAt;

                foreach ($order['items'] as $item) {
                    $orderItems[] = [
                        'order_id' => $orderId,
                        'product_id' => (int) $item['productId'],
                        'name' => $item['name'],
                        'unit' => $item['unit'],
                        'unit_price' => $item['unitPrice'],
                        'quantity' => $item['quantity'],
                        'line_total' => $item['lineTotal'],
                        'created_at' => $createdAt,
                        'updated_at' => $updatedAt,
                    ];
                }
            }

            foreach ($orderItems as $orderItem) {
                $keys = [
                    'order_id' => $orderItem['order_id'],
                    'product_id' => $orderItem['product_id'],
                ];
                $values = $orderItem;
                unset($values['order_id'], $values['product_id']);

                DB::table('order_items')->updateOrInsert($keys, $values);
            }
        });
    }
}

<?php

use Database\Seeders\DatabaseSeeder;

it('returns real order details only when reference and account phone both match', function () {
    $this->seed(DatabaseSeeder::class);

    $this->postJson('/api/order-tracking', [
        'reference' => 'tm-demo-001',
        'phone' => '000 000 001',
    ])
        ->assertOk()
        ->assertJsonPath('order.reference', 'TM-DEMO-001')
        ->assertJsonPath('order.status.code', 'en_attente')
        ->assertJsonPath('order.status.label', 'En attente')
        ->assertJsonPath('order.items.0.name', 'Riz brisé parfumé')
        ->assertJsonPath('order.items.0.quantity', 2)
        ->assertJsonMissingPath('order.checkout_token')
        ->assertJsonMissingPath('order.user');
});

it('does not reveal whether a reference or phone was incorrect', function () {
    $this->seed(DatabaseSeeder::class);

    $unknownReference = $this->postJson('/api/order-tracking', [
        'reference' => 'TM-UNKNOWN',
        'phone' => '000000001',
    ])->assertNotFound();

    $wrongPhone = $this->postJson('/api/order-tracking', [
        'reference' => 'TM-DEMO-001',
        'phone' => '000000999',
    ])->assertNotFound();

    expect($unknownReference->json('message'))->toBe($wrongPhone->json('message'));
});

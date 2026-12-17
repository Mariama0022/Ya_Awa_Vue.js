<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('does not expose a session to unauthenticated or non-admin users', function () {
    $this->getJson('/api/auth/me')->assertUnauthorized();

    $user = User::create([
        'name' => 'Client Démo',
        'email' => 'customer@example.test',
        'password' => 'CustomerPass1!',
        'is_admin' => false,
    ]);

    $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'CustomerPass1!',
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'Connexion refusée. Vérifiez votre email et votre mot de passe.');

    $this->getJson('/api/auth/me')->assertUnauthorized();
});

it('authenticates an administrator, returns only safe identity data, and logs out', function () {
    $admin = User::create([
        'name' => 'Awa Démo',
        'email' => 'awa@example.test',
        'password' => 'SecureAdminPass1!',
        'is_admin' => true,
    ]);

    $this->postJson('/api/auth/login', [
        'email' => $admin->email,
        'password' => 'SecureAdminPass1!',
    ])
        ->assertOk()
        ->assertJsonPath('user.email', $admin->email)
        ->assertJsonMissingPath('user.password')
        ->assertJsonMissingPath('user.is_admin');

    $this->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('user.id', $admin->id)
        ->assertJsonPath('user.name', $admin->name);

    $this->postJson('/api/auth/logout')
        ->assertOk()
        ->assertJsonStructure(['csrf_token']);

    $this->getJson('/api/auth/me')->assertUnauthorized();

    expect(Hash::check('SecureAdminPass1!', $admin->fresh()->password))->toBeTrue();
});

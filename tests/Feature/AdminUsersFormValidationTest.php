<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

test('admin create user form requires all fields to be filled', function () {
    $master = User::factory()->root()->create([
        'email' => 'admin@meunegocio.cloud',
        'name' => 'Administrador Master',
        'password' => bcrypt('secret123'),
    ]);

    $this->actingAs($master, 'web');

    // Test with missing name
    $response = $this->postJson('/api/admin/users', [
        'name' => '',
        'email' => 'test@empresa.com',
        'password' => 'Senha@123',
        'role' => 'owner',
    ]);

    $response->assertStatus(422); // Validation error

    // Test with missing email
    $response = $this->postJson('/api/admin/users', [
        'name' => 'Test User',
        'email' => '',
        'password' => 'Senha@123',
        'role' => 'owner',
    ]);

    $response->assertStatus(422); // Validation error

    // Test with missing password
    $response = $this->postJson('/api/admin/users', [
        'name' => 'Test User',
        'email' => 'test@empresa.com',
        'password' => '',
        'role' => 'owner',
    ]);

    $response->assertStatus(422); // Validation error

    // Test with all fields filled - should succeed
    $response = $this->postJson('/api/admin/users', [
        'name' => 'Test User',
        'email' => 'test-complete@empresa.com',
        'password' => 'Senha@123',
        'role' => 'owner',
    ]);

    $response->assertStatus(201);
    $this->assertDatabaseHas('users', ['email' => 'test-complete@empresa.com']);

    $this->postJson('/api/admin/users', [
        'name' => 'Outro usuário',
        'email' => 'test-complete@empresa.com',
        'password' => 'Senha@123',
        'role' => 'owner',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Este e-mail já está cadastrado.');
});

test('master updates user name and email and invalidates the previous reset token', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL, 'company_id' => null]);
    $user = User::factory()->create(['email' => 'antigo@example.com']);
    $companyId = $user->company_id;
    DB::table('password_reset_tokens')->insert([
        'email' => $user->email, 'token' => 'token', 'created_at' => now(),
    ]);

    $this->actingAs($master)->patchJson("/api/admin/users/{$user->id}", [
        'name' => ' Nome atualizado ',
        'email' => ' NOVO@example.com ',
    ])->assertOk()
        ->assertJsonPath('data.name', 'Nome atualizado')
        ->assertJsonPath('data.email', 'novo@example.com');

    $this->assertDatabaseHas('users', [
        'id' => $user->id, 'name' => 'Nome atualizado', 'email' => 'novo@example.com',
        'company_id' => $companyId, 'role' => 'owner', 'email_verified_at' => null,
    ]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'antigo@example.com']);
});

test('user updates require master authorization and reject invalid or duplicate values', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL, 'company_id' => null]);
    $user = User::factory()->create(['email' => 'primeiro@example.com']);
    User::factory()->create(['email' => 'Segundo@Example.com']);

    $this->actingAs($user)->patchJson("/api/admin/users/{$user->id}", [
        'name' => 'Alterado', 'email' => 'novo@example.com',
    ])->assertForbidden();

    $this->actingAs($master)->patchJson("/api/admin/users/{$user->id}", [
        'name' => '  ', 'email' => 'invalido',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.name.0', 'Informe o nome.')
        ->assertJsonPath('errors.email.0', 'Informe um e-mail válido.');

    $this->patchJson("/api/admin/users/{$user->id}", [
        'name' => 'Alterado', 'email' => 'SEGUNDO@example.com',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'Este e-mail já está cadastrado.');
    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'primeiro@example.com']);
});

test('master name can be changed but master email is protected', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL, 'company_id' => null]);
    $this->actingAs($master)->patchJson("/api/admin/users/{$master->id}", [
        'name' => 'Novo nome', 'email' => 'outro@example.com',
    ])->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'O e-mail do administrador master não pode ser alterado.');

    $this->patchJson("/api/admin/users/{$master->id}", [
        'name' => 'Novo nome', 'email' => User::MASTER_ADMIN_EMAIL,
    ])->assertOk()->assertJsonPath('data.name', 'Novo nome');

    $this->assertDatabaseHas('users', ['id' => $master->id, 'email' => User::MASTER_ADMIN_EMAIL]);
});

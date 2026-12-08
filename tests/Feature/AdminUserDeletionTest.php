<?php

use App\Models\Collaborator;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('master deletes an owner and owned company data without affecting other companies', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL, 'company_id' => null]);
    $owner = User::factory()->create(['company_id' => null]);
    $company = Company::factory()->create(['owner_id' => $owner->id]);
    $owner->update(['company_id' => $company->id]);
    $member = User::factory()->create(['company_id' => $company->id]);
    $collaborator = Collaborator::factory()->create(['company_id' => $company->id]);
    $token = $member->createToken('test')->accessToken;
    DB::table('password_reset_tokens')->insert(['email' => $member->email, 'token' => 'token', 'created_at' => now()]);
    $other = User::factory()->create();
    $otherCompanyId = $other->company_id;

    $this->actingAs($master)->deleteJson("/api/admin/users/{$owner->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Acesso e dados associados excluídos com sucesso.');

    $this->assertDatabaseMissing('users', ['id' => $owner->id]);
    $this->assertDatabaseMissing('users', ['id' => $member->id]);
    $this->assertDatabaseMissing('companies', ['id' => $company->id]);
    $this->assertDatabaseMissing('collaborators', ['id' => $collaborator->id]);
    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->id]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $member->email]);
    $this->assertDatabaseHas('users', ['id' => $other->id]);
    $this->assertDatabaseHas('companies', ['id' => $otherCompanyId]);
});

test('deleting a user does not delete a company owned by someone else', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL, 'company_id' => null]);
    $owner = User::factory()->create(['company_id' => null]);
    $company = Company::factory()->create(['owner_id' => $owner->id]);
    $member = User::factory()->create(['company_id' => $company->id]);

    $this->actingAs($master)->deleteJson("/api/admin/users/{$member->id}")->assertOk();

    $this->assertDatabaseMissing('users', ['id' => $member->id]);
    $this->assertDatabaseHas('companies', ['id' => $company->id]);
    $this->assertDatabaseHas('users', ['id' => $owner->id]);
});

test('only master may delete and master cannot be deleted directly or through a company', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL, 'company_id' => null]);
    $owner = User::factory()->create(['company_id' => null]);
    $company = Company::factory()->create(['owner_id' => $owner->id]);
    $master->update(['company_id' => $company->id]);

    $this->actingAs($owner)->deleteJson("/api/admin/users/{$owner->id}")->assertForbidden();
    $this->actingAs($master)->deleteJson("/api/admin/users/{$master->id}")->assertForbidden();
    $this->actingAs($master)->deleteJson("/api/admin/users/{$owner->id}")->assertStatus(409);

    $this->assertDatabaseHas('users', ['id' => $master->id]);
    $this->assertDatabaseHas('users', ['id' => $owner->id]);
    $this->assertDatabaseHas('companies', ['id' => $company->id]);
});

test('deletion is blocked when a company member owns another company', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL, 'company_id' => null]);
    $owner = User::factory()->create(['company_id' => null]);
    $company = Company::factory()->create(['owner_id' => $owner->id]);
    $member = User::factory()->create(['company_id' => $company->id]);
    $otherCompany = Company::factory()->create(['owner_id' => $member->id]);

    $this->actingAs($master)->deleteJson("/api/admin/users/{$owner->id}")->assertStatus(409);

    $this->assertDatabaseHas('users', ['id' => $member->id]);
    $this->assertDatabaseHas('companies', ['id' => $company->id]);
    $this->assertDatabaseHas('companies', ['id' => $otherCompany->id]);
});

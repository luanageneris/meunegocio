<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

function createAccessAudit(User $user, string $action, string $date): void
{
    $log = new AuditLog([
        'company_id' => $user->company_id,
        'user_id' => $user->id,
        'action' => $action,
        'model' => User::class,
        'model_id' => $user->id,
        'ip_address' => '127.0.0.1',
    ]);
    $log->created_at = Carbon::parse($date);
    $log->updated_at = $log->created_at;
    $log->save();
}

test('statistics include every day and month, including zeros and the current periods', function () {
    Carbon::setTestNow('2026-03-01 12:00:00');
    $master = User::factory()->root()->create(['email' => 'admin@meunegocio.cloud']);
    $user = User::factory()->create();

    createAccessAudit($user, 'login', '2026-02-01 00:00:00');
    createAccessAudit($user, 'login_failed', '2026-03-01 11:00:00');
    createAccessAudit($master, 'login', '2026-03-01 10:00:00');
    createAccessAudit($user, 'login', '2025-04-01 10:00:00');
    createAccessAudit($user, 'login', '2025-03-31 23:59:59');
    createAccessAudit($user, 'login', '2026-03-02 00:00:00');
    createAccessAudit($user, 'update', '2026-03-01 10:00:00');

    $response = $this->actingAs($master, 'web')->getJson('/api/admin/access-logs/statistics')->assertOk();
    $daily = $response->json('data.daily');
    $monthly = $response->json('data.monthly');

    expect($daily)->toHaveCount(30)
        ->and($daily[0])->toBe(['date' => '2026-03-01', 'count' => 2])
        ->and($daily[28])->toBe(['date' => '2026-02-01', 'count' => 1])
        ->and($daily[29])->toBe(['date' => '2026-01-31', 'count' => 0])
        ->and($monthly)->toHaveCount(12)
        ->and($monthly[0])->toBe(['month' => '2026-03', 'count' => 2])
        ->and($monthly[1])->toBe(['month' => '2026-02', 'count' => 1])
        ->and($monthly[11])->toBe(['month' => '2025-04', 'count' => 1]);
    Carbon::setTestNow();
});

test('access log endpoints are restricted to the master administrator', function () {
    $owner = User::factory()->create();
    $otherRoot = User::factory()->root()->create();

    $urls = ['/api/admin/access-logs', '/api/admin/access-logs/statistics', '/api/admin/access-logs/export'];
    foreach ($urls as $url) {
        $this->getJson($url)->assertUnauthorized();
    }

    foreach ($urls as $url) {
        $this->actingAs($owner, 'web')->getJson($url)->assertForbidden();
        $this->actingAs($otherRoot, 'web')->getJson($url)->assertForbidden();
    }
});

test('access log page receives the configured security alert recipient', function () {
    config(['mail.security_email' => 'seguranca@example.test']);
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL]);

    $this->actingAs($master, 'web')->get('/admin/access-logs')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('AccessLogs')->where('securityAlertEmail', 'seguranca@example.test'));
});

test('listing and xlsx export use the same access events and store formulas as text', function () {
    $master = User::factory()->root()->create(['email' => 'admin@meunegocio.cloud']);
    $user = User::factory()->create(['name' => '=1+1']);
    createAccessAudit($user, 'login', '2026-03-01 10:00:00');
    createAccessAudit($user, 'login_failed', '2026-03-01 11:00:00');
    createAccessAudit($user, 'update', '2026-03-01 12:00:00');
    $this->actingAs($master, 'web');

    $this->getJson('/api/admin/access-logs')
        ->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.status', 'failed')
        ->assertJsonPath('data.1.status', 'success');

    $response = $this->get('/api/admin/access-logs/export')
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertDownload('logs-de-acesso.xlsx');
    $file = tempnam(sys_get_temp_dir(), 'access-logs-');
    try {
        file_put_contents($file, $response->streamedContent());
        $spreadsheet = IOFactory::createReader('Xlsx')->load($file);
        $sheet = $spreadsheet->getActiveSheet();
        expect($sheet->getTitle())->toBe('Logs de acesso')
            ->and($sheet->getCell('A1')->getValue())->toBe('Usuário')
            ->and($sheet->getCell('E1')->getValue())->toBe('Data/Hora (UTC)')
            ->and($sheet->getHighestRow())->toBe(3)
            ->and($sheet->getCell('A2')->getValue())->toBe('=1+1')
            ->and($sheet->getCell('A2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getCell('D2')->getValue())->toBe('Falha')
            ->and($sheet->getCell('D3')->getValue())->toBe('Sucesso')
            ->and($sheet->getCell('E2')->getValue())->toBe('01/03/2026 11:00:00');
        $spreadsheet->disconnectWorksheets();
    } finally {
        unlink($file);
    }
});

test('failure filter applies before pagination and to the excel export', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL]);
    $user = User::factory()->create();
    for ($i = 0; $i < 21; $i++) {
        createAccessAudit($user, 'login_failed', '2026-03-01 10:00:00');
    }
    createAccessAudit($user, 'login', '2026-03-01 11:00:00');
    createAccessAudit($user, 'access_denied', '2026-03-01 12:00:00');
    $this->actingAs($master, 'web');

    $this->getJson('/api/admin/access-logs?status=failed')
        ->assertOk()->assertJsonCount(20, 'data')
        ->assertJsonPath('pagination.total', 21)
        ->assertJsonPath('pagination.last_page', 2)
        ->assertJsonPath('data.0.status', 'failed');
    $this->getJson('/api/admin/access-logs?status=failed&page=2')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'failed');
    $this->getJson('/api/admin/access-logs?status=invalid')->assertUnprocessable();
    $this->getJson('/api/admin/access-logs/export?status=invalid')->assertUnprocessable();

    $response = $this->get('/api/admin/access-logs/export?status=failed')->assertOk();
    $file = tempnam(sys_get_temp_dir(), 'failed-logs-');
    try {
        file_put_contents($file, $response->streamedContent());
        $spreadsheet = IOFactory::createReader('Xlsx')->load($file);
        $sheet = $spreadsheet->getActiveSheet();
        expect($sheet->getHighestRow())->toBe(22)
            ->and($sheet->getCell('D2')->getValue())->toBe('Falha')
            ->and($sheet->getCell('D22')->getValue())->toBe('Falha');
        $spreadsheet->disconnectWorksheets();
    } finally {
        unlink($file);
    }
});

test('month and year filters combine with status before pagination and export', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL]);
    $user = User::factory()->create();
    for ($i = 0; $i < 21; $i++) {
        createAccessAudit($user, 'login_failed', '2026-02-28 23:59:59');
    }
    createAccessAudit($user, 'login_failed', '2026-02-01 00:00:00');
    createAccessAudit($user, 'login', '2026-02-15 12:00:00');
    createAccessAudit($user, 'login_failed', '2026-03-01 00:00:00');
    createAccessAudit($user, 'login_failed', '2025-02-15 12:00:00');
    $this->actingAs($master, 'web');

    $this->getJson('/api/admin/access-logs?status=failed&month=2&year=2026')
        ->assertOk()->assertJsonCount(20, 'data')
        ->assertJsonPath('pagination.total', 22)
        ->assertJsonPath('pagination.last_page', 2);
    $this->getJson('/api/admin/access-logs?status=failed&month=2&year=2026&page=2')
        ->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/admin/access-logs?month=2')
        ->assertOk()->assertJsonPath('pagination.total', 24);
    $this->getJson('/api/admin/access-logs?year=2026')
        ->assertOk()->assertJsonPath('pagination.total', 24);
    $this->getJson('/api/admin/access-logs?month=0')->assertUnprocessable();
    $this->getJson('/api/admin/access-logs?year=2026.5')->assertUnprocessable();
    $this->getJson('/api/admin/access-logs/export?month=13&year=2026')->assertUnprocessable();

    $response = $this->get('/api/admin/access-logs/export?status=failed&month=2&year=2026')->assertOk();
    $file = tempnam(sys_get_temp_dir(), 'period-logs-');
    try {
        file_put_contents($file, $response->streamedContent());
        $spreadsheet = IOFactory::createReader('Xlsx')->load($file);
        $sheet = $spreadsheet->getActiveSheet();
        expect($sheet->getHighestRow())->toBe(23)
            ->and($sheet->getCell('D2')->getValue())->toBe('Falha')
            ->and($sheet->getCell('E2')->getValue())->toBe('28/02/2026 23:59:59')
            ->and($sheet->getCell('E23')->getValue())->toBe('01/02/2026 00:00:00');
        $spreadsheet->disconnectWorksheets();
    } finally {
        unlink($file);
    }
});

test('denied web redirects and api requests are recorded without request data', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL]);
    $user = User::factory()->create();
    $this->actingAs($user, 'web');

    $this->get('/admin/usuarios?token=segredo')->assertRedirect('/dashboard');
    $this->postJson("/api/auth/impersonate/{$master->id}?token=segredo", ['password' => 'segredo'])
        ->assertForbidden();

    $logs = AuditLog::query()->where('action', 'access_denied')->orderBy('id')->get();
    expect($logs)->toHaveCount(2)
        ->and($logs[0]->endpoint)->toBe('admin/usuarios')
        ->and($logs[0]->new_values)->toBe(['method' => 'GET'])
        ->and($logs[1]->endpoint)->toBe('api/auth/impersonate/{user}')
        ->and($logs[1]->new_values)->toBe(['method' => 'POST'])
        ->and($logs[1]->company_id)->toBe($user->company_id)
        ->and($logs[1]->user_id)->toBe($user->id);

    $this->actingAs($master, 'sanctum')->getJson('/api/admin/access-logs')
        ->assertOk()
        ->assertJsonPath('data.0.status', 'denied')
        ->assertJsonPath('data.0.method', 'POST')
        ->assertJsonPath('data.0.endpoint', 'api/auth/impersonate/{user}')
        ->assertJsonPath('data.1.status', 'denied');

    $this->getJson('/api/admin/access-logs/statistics')->assertOk()
        ->assertJsonPath('data.daily.0.count', 2);

    $response = $this->get('/api/admin/access-logs/export')->assertOk();
    $file = tempnam(sys_get_temp_dir(), 'denied-logs-');
    try {
        file_put_contents($file, $response->streamedContent());
        $spreadsheet = IOFactory::createReader('Xlsx')->load($file);
        $sheet = $spreadsheet->getActiveSheet();
        expect($sheet->getCell('D2')->getValue())->toBe('Acesso negado')
            ->and($sheet->getCell('F2')->getValue())->toBe('POST')
            ->and($sheet->getCell('G2')->getValue())->toBe('api/auth/impersonate/{user}');
        $spreadsheet->disconnectWorksheets();
    } finally {
        unlink($file);
    }
});

test('denials for users without a company are recorded but anonymous requests are not attributed', function () {
    $user = User::factory()->create(['company_id' => null]);

    $this->getJson('/api/admin/users')->assertUnauthorized();
    $this->assertDatabaseCount('audit_logs', 0);

    $this->actingAs($user, 'web')->getJson('/api/admin/users')->assertForbidden();
    $this->assertDatabaseHas('audit_logs', [
        'company_id' => null,
        'user_id' => $user->id,
        'action' => 'access_denied',
        'endpoint' => 'api/admin/users',
    ]);
});

test('authorization exceptions from controllers are recorded', function () {
    $master = User::factory()->root()->create(['email' => User::MASTER_ADMIN_EMAIL]);
    $otherRoot = User::factory()->root()->create();

    $this->actingAs($master, 'web')->postJson("/api/admin/users/{$otherRoot->id}/reset-password")
        ->assertForbidden();

    $this->assertDatabaseHas('audit_logs', [
        'company_id' => $master->company_id,
        'user_id' => $master->id,
        'action' => 'access_denied',
        'endpoint' => 'api/admin/users/{user}/reset-password',
    ]);
});

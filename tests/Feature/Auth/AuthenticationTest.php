<?php

use App\Jobs\SendLoginLockoutAlert;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use App\Services\LoginThrottleService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertStatus(200)->assertSee('<html lang="pt-BR"', false);
});

test('login csrf token can be renewed after an idle form', function () {
    $this->withSession(['_token' => 'expired-token'])
        ->getJson(route('auth.csrf-token'))
        ->assertOk()
        ->assertJsonStructure(['data' => ['token']])
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('web sessions expire after 15 minutes and when the browser closes', function () {
    expect(config('session.lifetime'))->toBe(15);
    expect(config('session.expire_on_close'))->toBeTrue();
});

test('users can stay authenticated when remember is selected', function () {
    $user = User::factory()->withoutTwoFactor()->create();
    $recallerName = Auth::guard('web')->getRecallerName();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => true,
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertCookie($recallerName);
    expect($user->fresh()->getRememberToken())->not->toBeNull();
});

test('users do not receive a remember cookie when remember is not selected', function () {
    $user = User::factory()->withoutTwoFactor()->create([
        'remember_token' => null,
    ]);
    $recallerName = Auth::guard('web')->getRecallerName();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => false,
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertCookieMissing($recallerName);
});

test('logout expires the remember cookie and invalidates its token', function () {
    $user = User::factory()->withoutTwoFactor()->create();
    $recallerName = Auth::guard('web')->getRecallerName();

    $loginResponse = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => true,
    ]);

    $rememberToken = $user->fresh()->getRememberToken();

    expect($rememberToken)->not->toBeNull();

    $rememberCookie = collect($loginResponse->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === $recallerName);

    expect($rememberCookie)->not->toBeNull();

    $response = $this->withUnencryptedCookie(
        $recallerName,
        $rememberCookie->getValue(),
    )->post(route('logout'));

    $this->assertGuest();
    $response->assertCookieExpired($recallerName);
    expect($user->fresh()->getRememberToken())->not->toBe($rememberToken);
});

test('authenticated users are redirected away from login screen', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    $response = $this->actingAs($user)->get(route('login'));

    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('successful logins do not accumulate rate limit attempts', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    for ($attempt = 1; $attempt <= LoginThrottleService::MAX_ATTEMPTS + 2; $attempt++) {
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->create();

    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();

    $auditLog = AuditLog::query()
        ->where('user_id', $user->id)
        ->where('action', 'login_failed')
        ->latest('id')
        ->first();

    expect($auditLog)->not->toBeNull();
    expect($auditLog?->new_values['event'] ?? null)->toBe('login_failed');
    expect($auditLog?->new_values['ip_address'] ?? null)->toBe('127.0.0.1');
    expect($auditLog?->new_values['location'] ?? null)->toBe('Localizacao indisponivel');
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $this->assertGuest();
    $response->assertRedirect(route('home'));
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    $response = $this->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
    $response->assertJsonPath('message', 'Muitas tentativas de login. Tente novamente em 15 minuto(s).');
});

test('login lockout schedules only one security alert for the same user and ip', function () {
    Bus::fake();
    $user = User::factory()->create();

    for ($attempt = 1; $attempt <= LoginThrottleService::MAX_ATTEMPTS; $attempt++) {
        $this->withServerVariables([
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Chrome/142.0.0.0 Safari/537.36',
        ])->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect();
    }

    $this->withServerVariables([
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Chrome/142.0.0.0 Safari/537.36',
    ])->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertTooManyRequests();

    $this->withServerVariables([
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Chrome/142.0.0.0 Safari/537.36',
    ])->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertTooManyRequests();

    Bus::assertDispatchedTimes(SendLoginLockoutAlert::class, 1);
    Bus::assertDispatched(SendLoginLockoutAlert::class, fn (SendLoginLockoutAlert $job) => $job->userId === $user->id
        && str_contains($job->userAgent, 'Chrome')
        && $job->userAgent !== '');
});

test('successful login is stored in audit history with ip and location', function () {
    $user = User::factory()->create([
        'last_login_at' => null,
    ]);

    $this->withServerVariables([
        'REMOTE_ADDR' => '177.1.1.1',
    ])->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $auditLog = AuditLog::query()
        ->where('user_id', $user->id)
        ->where('action', 'login')
        ->latest('id')
        ->first();

    expect($auditLog)->not->toBeNull();
    expect($auditLog?->ip_address)->toBe('177.1.1.1');
    expect($auditLog?->new_values['location'] ?? null)->toBe('Localizacao indisponivel');
    expect($auditLog?->new_values['login_at'] ?? null)->not->toBeNull();
});

test('root user can unlock login attempts before decay window', function () {
    $company = Company::factory()->create();

    $root = User::factory()->root()->create([
        'company_id' => $company->id,
    ]);

    $lockedUser = User::factory()->create([
        'company_id' => $company->id,
    ]);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->withServerVariables([
            'REMOTE_ADDR' => '177.1.1.10',
        ])->post(route('login.store'), [
            'email' => $lockedUser->email,
            'password' => 'wrong-password',
        ]);
    }

    $this->withServerVariables([
        'REMOTE_ADDR' => '177.1.1.10',
    ])->postJson(route('login.store'), [
        'email' => $lockedUser->email,
        'password' => 'wrong-password',
    ])->assertTooManyRequests();

    $lockoutAudit = AuditLog::query()
        ->where('user_id', $lockedUser->id)
        ->where('action', 'login_failed')
        ->latest('id')
        ->get()
        ->first(fn (AuditLog $log) => ($log->new_values['event'] ?? null) === 'login_locked');

    expect($lockoutAudit)->not->toBeNull();
    expect($lockoutAudit?->new_values['ip_address'] ?? null)->toBe('177.1.1.10');
    expect($lockoutAudit?->new_values['location'] ?? null)->toBe('Localizacao indisponivel');

    $unlockResponse = $this->actingAs($root, 'web')->postJson('/api/auth/login-attempts/unlock', [
        'email' => $lockedUser->email,
        'ip_address' => '177.1.1.10',
    ]);

    $unlockResponse->assertOk();
    $unlockResponse->assertJsonPath('data.email', strtolower($lockedUser->email));

    $this->withServerVariables([
        'REMOTE_ADDR' => '177.1.1.10',
    ])->post(route('login.store'), [
        'email' => $lockedUser->email,
        'password' => 'wrong-password',
    ])->assertStatus(302);
});

describe('login CSRF protection', function () {
    beforeEach(function () {
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        $this->csrfUser = User::factory()->withoutTwoFactor()->create();
    });

    test('valid credentials cannot bypass a missing or incorrect CSRF token', function (?string $token) {
        $data = ['email' => $this->csrfUser->email, 'password' => 'password'];
        if ($token !== null) {
            $data['_token'] = $token;
        }

        $this->withSession(['_token' => 'valid-csrf-token'])
            ->postJson(route('login.store'), $data)
            ->assertStatus(419);

        $this->assertGuest();
    })->with(['missing' => [null], 'incorrect' => ['incorrect-csrf-token']]);

    test('matching CSRF tokens allow normal authentication', function () {
        $this->withSession(['_token' => 'valid-csrf-token'])
            ->post(route('login.store'), [
                'email' => $this->csrfUser->email,
                'password' => 'password',
                '_token' => 'valid-csrf-token',
            ])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($this->csrfUser);
    });
});

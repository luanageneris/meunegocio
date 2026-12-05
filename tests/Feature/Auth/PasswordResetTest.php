<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\LoginThrottleService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Mailer\Exception\TransportException;

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('password recovery response does not reveal whether an email exists', function () {
    Notification::fake();
    $user = User::factory()->create();
    $genericMessage = 'Se existir uma conta com este e-mail, você receberá um link para recuperar o acesso.';

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status', $genericMessage)
        ->assertSessionHas('email_submitted', $user->email)
        ->assertSessionHasNoErrors();

    $this->post(route('password.email'), ['email' => 'unknown@example.test'])
        ->assertSessionHas('status', $genericMessage)
        ->assertSessionHas('email_submitted', 'unknown@example.test')
        ->assertSessionHasNoErrors();
});

test('password recovery shows a friendly message when email delivery is unavailable', function () {
    $broker = Mockery::mock(PasswordBroker::class);
    $broker->shouldReceive('sendResetLink')
        ->once()
        ->with(['email' => 'user@example.test'])
        ->andThrow(new TransportException('SMTP authentication failed'));

    Password::shouldReceive('broker')
        ->once()
        ->with('users')
        ->andReturn($broker);

    $this->from(route('password.request'))
        ->followingRedirects()
        ->post(route('password.email'), ['email' => 'user@example.test'])
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/ForgotPassword')
            ->where('serviceError', 'O serviço de envio de e-mails está temporariamente indisponível. Tente novamente mais tarde.'));
});

test('password recovery requires a valid email in portuguese', function () {
    $this->post(route('password.email'), ['email' => ''])
        ->assertSessionHasErrors(['email' => 'Informe seu e-mail.']);

    $this->post(route('password.email'), ['email' => 'invalid-email'])
        ->assertSessionHasErrors(['email' => 'Informe um e-mail válido.']);
});

test('requesting another reset link invalidates the previous token', function () {
    Notification::fake();
    config(['auth.passwords.users.throttle' => 0]);
    $user = User::factory()->create();
    $broker = Password::broker();
    $oldToken = $broker->createToken($user);

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($broker, $oldToken, $user) {
        expect($broker->tokenExists($user, $oldToken))->toBeFalse()
            ->and($broker->tokenExists($user, $notification->token))->toBeTrue();

        return true;
    });
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->get(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ]));

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => $page
                ->component('auth/ResetPassword')
                ->where('tokenValid', true));

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('root password can be reset with a valid token', function () {
    $user = User::factory()->root()->create();
    $oldHash = $user->password;
    $token = Password::createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('newpassword123', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->password)->not->toBe($oldHash);
});

test('password cannot be reset with invalid token', function () {
    $user = User::factory()->create();

    $response = $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHasErrors('email');
});

test('password confirmation mismatch returns a portuguese message', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->from(route('password.reset', [
        'token' => $token,
        'email' => $user->email,
    ]))->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'differentpassword123',
    ])->assertSessionHasErrors([
        'password' => 'A confirmação da senha não corresponde à nova senha.',
    ]);
});

test('expired or already used reset links are identified when opened', function () {
    $user = User::factory()->create();

    $this->get(route('password.reset', [
        'token' => 'expired-or-used-token',
        'email' => $user->email,
    ]))->assertOk()
        ->assertInertia(fn ($page) => $page->where('tokenValid', false));
});

test('password reset links expire after 24 hours', function () {
    expect(config('auth.passwords.users.expire'))->toBe(1440);
});

test('password reset invalidates existing sessions and remember token', function () {
    config(['session.driver' => 'database']);

    $user = User::factory()->create();
    $oldRememberToken = $user->getRememberToken();
    $token = Password::createToken($user);

    DB::table('sessions')->insert([
        'id' => 'test-session',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => 'test',
        'last_activity' => now()->timestamp,
    ]);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertSessionHasNoErrors();

    expect(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse()
        ->and($user->fresh()->getRememberToken())->not->toBe($oldRememberToken);
});

test('password reset clears login lockouts for the user', function () {
    $user = User::factory()->create();
    $ipAddress = '192.0.2.50';
    $token = Password::createToken($user);
    $throttleKey = app(LoginThrottleService::class)->makeThrottleKey($user->email, $ipAddress);

    RateLimiter::hit(md5('login'.$throttleKey), 15 * 60);

    AuditLog::create([
        'company_id' => $user->company_id,
        'user_id' => $user->id,
        'action' => 'login_failed',
        'model' => User::class,
        'model_id' => $user->id,
        'new_values' => ['event' => 'login_failed'],
        'ip_address' => $ipAddress,
        'endpoint' => 'login',
    ]);

    expect(RateLimiter::attempts(md5('login'.$throttleKey)))->toBe(1);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])->assertSessionHasNoErrors();

    expect(RateLimiter::attempts(md5('login'.$throttleKey)))->toBe(0);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'newpassword123',
    ])->assertRedirect(route('dashboard', absolute: false));
});

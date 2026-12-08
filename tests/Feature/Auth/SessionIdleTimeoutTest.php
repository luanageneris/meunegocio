<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->user = User::factory()->withoutTwoFactor()->create();
    $this->recallerName = Auth::guard('web')->getRecallerName();
    $this->loginResponse = $this->post(route('login.store'), [
        'email' => $this->user->email,
        'password' => 'password',
        'remember' => true,
    ]);

    $this->recallerCookie = $this->loginResponse->getCookie($this->recallerName, false);
    $this->activityCookie = $this->loginResponse->getCookie('auth_activity', false);

    expect($this->recallerCookie)->not->toBeNull()
        ->and($this->activityCookie)->not->toBeNull();

    $this->app['session']->flush();
    Auth::forgetGuards();
    $this->withUnencryptedCookie($this->recallerName, $this->recallerCookie->getValue());
});

test('remembered browsers can resume access before the idle deadline', function () {
    $this->travel(14)->minutes();
    $this->travel(59)->seconds();

    $this->withUnencryptedCookie('auth_activity', $this->activityCookie->getValue())
        ->get(route('dashboard'))
        ->assertOk();

    $this->assertAuthenticatedAs($this->user);
    expect($this->activityCookie->isHttpOnly())->toBeTrue();
});

test('replaying remembered cookies at the idle deadline is rejected without javascript', function () {
    $token = $this->user->fresh()->getRememberToken();
    $this->travel(15)->minutes();

    $this->withUnencryptedCookie('auth_activity', $this->activityCookie->getValue())
        ->get(route('dashboard'))
        ->assertRedirect(route('login', ['error' => 'session_expired']))
        ->assertCookieExpired($this->recallerName)
        ->assertCookieExpired('auth_activity');

    $this->assertGuest('web');
    expect($this->user->fresh()->getRememberToken())->not->toBe($token);
});

test('remembered stateful API requests also enforce the idle deadline', function () {
    $this->travel(15)->minutes();

    $this->withCredentials()
        ->withHeader('Origin', 'http://localhost')
        ->withUnencryptedCookie('auth_activity', $this->activityCookie->getValue())
        ->getJson('/api/auth/user')
        ->assertUnauthorized()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('message', 'Sua sessão expirou por inatividade. Entre novamente.');

    $this->assertGuest('web');
});

test('remembered sessions fail closed without a valid matching activity cookie', function (string $variant) {
    if ($variant === 'tampered') {
        $this->withUnencryptedCookie('auth_activity', $this->activityCookie->getValue().'tampered');
    } elseif ($variant !== 'missing') {
        $this->withCookie('auth_activity', json_encode([
            'user_id' => $variant === 'other-user' ? 'another-user' : (string) $this->user->id,
            'token_hash' => $variant === 'other-token' ? hash('sha256', 'another-token') : hash('sha256', $this->user->getRememberToken()),
            'last_activity' => $variant === 'future' ? now()->addMinute()->getTimestamp() : now()->getTimestamp(),
        ], JSON_THROW_ON_ERROR));
    }

    $this->get(route('dashboard'))
        ->assertRedirect(route('login', ['error' => 'session_expired']));

    $this->assertGuest('web');
})->with(['missing', 'tampered', 'other-user', 'other-token', 'future']);

test('active sessions renew their server-side inactivity deadline', function () {
    $this->withUnencryptedCookie('auth_activity', $this->activityCookie->getValue())
        ->get(route('dashboard'))
        ->assertOk();

    Auth::forgetGuards();
    $this->travel(14)->minutes();
    $this->get(route('dashboard'))->assertOk();

    Auth::forgetGuards();
    $this->travel(14)->minutes();
    $this->get(route('dashboard'))->assertOk();

    Auth::forgetGuards();
    $this->travel(15)->minutes();
    $this->get(route('dashboard'))
        ->assertRedirect(route('login', ['error' => 'session_expired']));

    $this->assertGuest('web');
});

test('an expired remembered session does not block a valid password reset link', function () {
    $token = Password::broker()->createToken($this->user);
    $this->travel(15)->minutes();

    $this->withUnencryptedCookie('auth_activity', $this->activityCookie->getValue())
        ->get(route('password.reset', ['token' => $token, 'email' => $this->user->email]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/ResetPassword')->where('tokenValid', true));

    $this->assertGuest('web');
});

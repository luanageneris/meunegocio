<?php

use App\Jobs\SendLoginLockoutAlert;
use App\Mail\LoginLockoutAlertMail;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

test('lockout alert creates a 24 hour reset link and includes security details', function () {
    Mail::fake();
    $user = User::factory()->create();
    $lockedAt = now();

    foreach (range(1, 5) as $offset) {
        AuditLog::create([
            'company_id' => $user->company_id,
            'user_id' => $user->id,
            'action' => 'login_failed',
            'model' => User::class,
            'model_id' => $user->id,
            'new_values' => [
                'event' => 'login_failed',
                'attempted_at' => $lockedAt->copy()->subSeconds($offset)->toISOString(),
            ],
            'ip_address' => '192.0.2.20',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/142.0.0.0',
            'endpoint' => 'login',
        ]);
    }

    (new SendLoginLockoutAlert(
        userId: $user->id,
        ipAddress: '192.0.2.20',
        userAgent: 'Mozilla/5.0 (Windows NT 10.0) Chrome/142.0.0.0',
        location: 'São Paulo, Brasil',
        lockedAt: $lockedAt,
    ))->handle();

    Mail::assertSent(LoginLockoutAlertMail::class, function (LoginLockoutAlertMail $mail) use ($user) {
        expect($mail->hasTo($user->email))->toBeTrue()
            ->and($mail->attemptCount)->toBe(5)
            ->and($mail->attemptTimes)->toHaveCount(5)
            ->and($mail->location)->toBe('São Paulo, Brasil')
            ->and($mail->browser)->toContain('Google Chrome')
            ->and($mail->browser)->toContain('Windows')
            ->and(Password::broker()->tokenExists($user, $mail->token))->toBeTrue()
            ->and(round($mail->lockedAt->diffInMinutes($mail->expiresAt), 2))->toBe(1440.0);

        return true;
    });
});

test('new lockout alert invalidates the previous reset token', function () {
    Mail::fake();
    $user = User::factory()->create();
    $broker = Password::broker();
    $oldToken = $broker->createToken($user);

    $job = new SendLoginLockoutAlert(
        userId: $user->id,
        ipAddress: '192.0.2.20',
        userAgent: 'Mozilla/5.0 Chrome/142.0.0.0',
        location: 'São Paulo, Brasil',
        lockedAt: now(),
    );

    expect($broker->tokenExists($user, $oldToken))->toBeTrue();

    $job->handle();

    Mail::assertSent(LoginLockoutAlertMail::class, function (LoginLockoutAlertMail $mail) use ($broker, $oldToken, $user) {
        expect($broker->tokenExists($user, $oldToken))->toBeFalse()
            ->and($broker->tokenExists($user, $mail->token))->toBeTrue();

        return true;
    });
});

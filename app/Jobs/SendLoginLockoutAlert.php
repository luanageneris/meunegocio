<?php

namespace App\Jobs;

use App\Mail\LoginLockoutAlertMail;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

class SendLoginLockoutAlert
{
    use Dispatchable;

    public function __construct(
        public int $userId,
        public ?string $ipAddress,
        public string $userAgent,
        public string $location,
        public Carbon $lockedAt,
    ) {}

    public function handle(): void
    {
        $user = User::query()->find($this->userId);

        if (! $user) {
            return;
        }

        $attempts = AuditLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'login_failed')
            ->where('ip_address', $this->ipAddress)
            ->where('created_at', '>=', $this->lockedAt->copy()->subMinutes(15))
            ->orderByDesc('created_at')
            ->get()
            ->filter(fn (AuditLog $log) => ($log->new_values['event'] ?? null) === 'login_failed')
            ->values();

        $token = Password::broker()->createToken($user);
        $expiresAt = now()->addMinutes((int) config('auth.passwords.users.expire'));
        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        Mail::to($user->email)->send(new LoginLockoutAlertMail(
            user: $user,
            resetUrl: $resetUrl,
            token: $token,
            lockedAt: $this->lockedAt,
            expiresAt: $expiresAt,
            attemptCount: max($attempts->count(), 1),
            attemptTimes: $attempts->map(fn (AuditLog $log) => $log->created_at->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i:s'))->all(),
            ipAddress: $this->ipAddress ?: 'Não identificado',
            location: $this->location,
            browser: $this->browserLabel($this->userAgent),
            userAgent: $this->userAgent !== '' ? $this->userAgent : 'Não identificado',
        ));
    }

    private function browserLabel(string $userAgent): string
    {
        $normalized = strtolower($userAgent);
        $browser = match (true) {
            str_contains($normalized, 'edg/') => 'Microsoft Edge',
            str_contains($normalized, 'opr/') || str_contains($normalized, 'opera') => 'Opera',
            str_contains($normalized, 'firefox/') => 'Mozilla Firefox',
            str_contains($normalized, 'chrome/') || str_contains($normalized, 'crios/') => 'Google Chrome',
            str_contains($normalized, 'safari/') => 'Safari',
            default => 'Navegador não identificado',
        };

        $system = match (true) {
            str_contains($normalized, 'windows') => 'Windows',
            str_contains($normalized, 'android') => 'Android',
            str_contains($normalized, 'iphone') || str_contains($normalized, 'ipad') => 'iOS',
            str_contains($normalized, 'mac os') || str_contains($normalized, 'macintosh') => 'macOS',
            str_contains($normalized, 'linux') => 'Linux',
            default => 'Sistema não identificado',
        };

        return "{$browser} · {$system}";
    }
}

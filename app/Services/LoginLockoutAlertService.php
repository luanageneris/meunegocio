<?php

namespace App\Services;

use App\Jobs\SendLoginLockoutAlert;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class LoginLockoutAlertService
{
    public function dispatch(User $user, Request $request, string $location): bool
    {
        $key = implode(':', [
            'login-lockout-alert',
            $user->id,
            hash('sha256', (string) $request->ip()),
        ]);

        if (! Cache::add($key, true, now()->addMinutes(LoginThrottleService::DECAY_MINUTES))) {
            return false;
        }

        try {
            SendLoginLockoutAlert::dispatchAfterResponse(
                $user->id,
                $request->ip(),
                (string) $request->userAgent(),
                $location,
                now(),
            );
        } catch (Throwable $exception) {
            Cache::forget($key);
            Log::error('Não foi possível agendar o alerta de bloqueio de login.', [
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'exception' => $exception,
            ]);

            return false;
        }

        return true;
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionIsActive
{
    private const ACTIVITY_COOKIE = 'auth_activity';

    private const ACTIVITY_SESSION_KEY = 'auth.last_activity';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return $next($request);
        }

        $guard = Auth::guard('web');
        $user = $guard->user();

        if ($user && $this->hasExpired($request, $user, $guard->viaRemember())) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->forgetActivityCookie();

            if (! $request->routeIs('password.reset')) {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Sua sessão expirou por inatividade. Entre novamente.'], 401)
                        ->header('Cache-Control', 'no-store, private')
                    : redirect()->guest(route('login', ['error' => 'session_expired']))
                        ->header('Cache-Control', 'no-store, private');
            }
        }

        $response = $next($request);
        $user = $guard->user();

        if ($user) {
            $lastActivity = now()->getTimestamp();
            $request->session()->put(self::ACTIVITY_SESSION_KEY, $lastActivity);

            Cookie::queue(Cookie::make(
                self::ACTIVITY_COOKIE,
                json_encode([
                    'user_id' => (string) $user->getAuthIdentifier(),
                    'token_hash' => hash('sha256', (string) $user->getRememberToken()),
                    'last_activity' => $lastActivity,
                ], JSON_THROW_ON_ERROR),
                (int) config('session.lifetime'),
                config('session.path'),
                config('session.domain'),
                config('session.secure'),
                true,
                false,
                config('session.same_site'),
            ));
        } elseif ($request->hasCookie(self::ACTIVITY_COOKIE)) {
            $this->forgetActivityCookie();
        }

        return $response;
    }

    private function hasExpired(Request $request, Authenticatable $user, bool $remembered): bool
    {
        $lastActivity = $request->session()->get(self::ACTIVITY_SESSION_KEY);

        if ($remembered) {
            $activity = json_decode((string) $request->cookie(self::ACTIVITY_COOKIE), true);

            if (! is_array($activity)
                || ($activity['user_id'] ?? null) !== (string) $user->getAuthIdentifier()
                || ! is_string($activity['token_hash'] ?? null)
                || ! hash_equals(hash('sha256', (string) $user->getRememberToken()), $activity['token_hash'])
            ) {
                return true;
            }

            $lastActivity = $activity['last_activity'] ?? null;

            if (! is_int($lastActivity)) {
                return true;
            }
        }

        return $lastActivity !== null && (
            ! is_int($lastActivity)
            || $lastActivity > now()->getTimestamp()
            || now()->getTimestamp() - $lastActivity >= (int) config('session.lifetime') * 60
        );
    }

    private function forgetActivityCookie(): void
    {
        Cookie::queue(Cookie::forget(
            self::ACTIVITY_COOKIE,
            config('session.path'),
            config('session.domain'),
        ));
    }
}

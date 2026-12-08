<?php

namespace App\Http\Middleware;

use App\Jobs\SendSensitiveFileProbeAlert;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DetectSensitiveFileProbes
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = '/'.$request->decodedPath();
        $category = match (true) {
            preg_match('~(?:^|/)\.env(?:\.[^/]+)?(?:/|$)~i', $path) === 1 => '.env',
            preg_match('~(?:^|/)\.git(?:/|$)~i', $path) === 1 => '.git',
            preg_match('~(?:^|/)\.aws/credentials(?:/|$)~i', $path) === 1 => '.aws/credentials',
            preg_match('~(?:^|/)credentials\.json(?:/|$)~i', $path) === 1 => 'credentials.json',
            preg_match('~(?:^|/)wp-config\.php(?:/|$)~i', $path) === 1 => 'wp-config.php',
            default => null,
        };

        if ($category === null) {
            return $next($request);
        }

        $ipAddress = $request->ip();
        $cacheKey = 'sensitive-file-probe:'.hash('sha256', ($ipAddress ?? 'unknown').'|'.$category);
        $reserved = false;

        try {
            if (Cache::add($cacheKey, true, now()->addMinutes(10))) {
                $reserved = true;
                SendSensitiveFileProbeAlert::dispatchAfterResponse(
                    $cacheKey,
                    $category,
                    Str::limit($request->method(), 16, ''),
                    $ipAddress,
                    now(),
                );
            }
        } catch (Throwable $exception) {
            report($exception);
            if ($reserved) {
                Cache::forget($cacheKey);
            }
        }

        return response('', 404)->header('Cache-Control', 'no-store');
    }
}

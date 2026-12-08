<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RecordDeniedAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $user = $request->user();

        if (($response->getStatusCode() !== 403 && ! $request->attributes->get('access_denied')) || ! $user instanceof User) {
            return $response;
        }

        try {
            AuditLog::create([
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'action' => 'access_denied',
                'model' => User::class,
                'model_id' => $user->id,
                'new_values' => ['method' => $request->method()],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'endpoint' => Str::limit($request->route()?->uri() ?? '[rota não identificada]', 255, ''),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $response;
    }
}

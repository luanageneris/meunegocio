<?php

namespace App\Actions\Fortify;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\LoginThrottleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ], $this->passwordValidationMessages())->validate();

        $knownIpAddresses = AuditLog::query()
            ->where('user_id', $user->id)
            ->whereIn('action', ['login', 'login_failed'])
            ->whereNotNull('ip_address')
            ->pluck('ip_address')
            ->filter()
            ->unique()
            ->all();

        $user->forceFill([
            'password' => $input['password'],
        ])->save();

        $user->forceFill([
            'remember_token' => Str::random(60),
        ])->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        app(LoginThrottleService::class)->clearAttempts($user->email, $knownIpAddresses);
    }
}

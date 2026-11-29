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
        ], [
            'password.required' => 'Informe uma nova senha.',
            'password.string' => 'A senha informada deve ser um texto válido.',
            'password.confirmed' => 'A confirmação da senha não corresponde à nova senha.',
            'password.letters' => 'A senha deve conter pelo menos uma letra.',
            'password.mixed' => 'A senha deve conter letras maiúsculas e minúsculas.',
            'password.numbers' => 'A senha deve conter pelo menos um número.',
            'password.symbols' => 'A senha deve conter pelo menos um símbolo.',
            'password.uncompromised' => 'Esta senha já apareceu em um vazamento. Escolha outra senha.',
        ])->validate();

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
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        app(LoginThrottleService::class)->clearAttempts($user->email, $knownIpAddresses);
    }
}

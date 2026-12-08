<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeAccessMail;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureMasterAdmin($request);

        $users = User::query()
            ->orderByDesc('last_login_at')
            ->orderBy('name')
            ->get()
            ->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'company_id' => $user->company_id,
                    'last_login_at' => $user->last_login_at ? $user->last_login_at->toISOString() : null,
                    'created_at' => $user->created_at?->toISOString(),
                    'updated_at' => $user->updated_at?->toISOString(),
                    'is_master_admin' => $user->isMasterAdmin(),
                ];
            });

        return response()->json([
            'data' => $users,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureMasterAdmin($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['nullable', 'string', Rule::in(['owner'])],
            'send_welcome_email' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Informe o nome.',
            'name.string' => 'O nome deve ser um texto.',
            'name.max' => 'O nome deve ter no máximo 255 caracteres.',
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'password.required' => 'Informe a senha.',
            'password.string' => 'A senha deve ser um texto.',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'role.string' => 'O perfil deve ser um texto.',
            'role.in' => 'O perfil selecionado é inválido.',
            'send_welcome_email.boolean' => 'A opção de envio de boas-vindas é inválida.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'owner',
            'email_verified_at' => now(),
            'company_id' => $request->company_id ?? null,
        ]);

        $response = [
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'last_login_at' => $user->last_login_at ? $user->last_login_at->toISOString() : null,
            ],
        ];

        if ($validated['send_welcome_email'] ?? false) {
            try {
                $token = Password::broker()->createToken($user);
                $resetUrl = rtrim(config('app.url'), '/').route('password.reset', [
                    'token' => $token,
                    'email' => $user->getEmailForPasswordReset(),
                ], false);

                Mail::to($user->email)->send(new WelcomeAccessMail(
                    $user->name,
                    $resetUrl,
                    (int) config('auth.passwords.users.expire'),
                ));
                $response['welcome_email'] = 'sent';
            } catch (\Throwable $exception) {
                report($exception);
                $response['welcome_email'] = 'failed';
            }
        }

        return response()->json($response, 201);
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->ensureMasterAdmin($request);

        if ($user->isRoot()) {
            abort(403, 'Não é permitido redefinir a senha de um usuário root.');
        }

        $newPassword = Str::password(12, true, true, false, false);

        $user->forceFill([
            'password' => Hash::make($newPassword),
        ])->save();

        return response()->json([
            'data' => [
                'user_id' => $user->id,
                'email' => $user->email,
                'new_password' => $newPassword,
            ],
            'message' => 'Senha redefinida com sucesso.',
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureMasterAdmin($request);

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'bail', 'required', 'string', 'email', 'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($user) {
                    if ($user->isMasterAdmin() && $value !== User::MASTER_ADMIN_EMAIL) {
                        $fail('O e-mail do administrador master não pode ser alterado.');
                    } elseif (! $user->isMasterAdmin() && $value === User::MASTER_ADMIN_EMAIL) {
                        $fail('Este e-mail é reservado para o administrador master.');
                    } elseif (User::query()->whereRaw('LOWER(email) = ?', [$value])->where('id', '!=', $user->id)->exists()) {
                        $fail('Este e-mail já está cadastrado.');
                    }
                },
            ],
        ], [
            'name.required' => 'Informe o nome.',
            'name.string' => 'O nome deve ser um texto.',
            'name.max' => 'O nome deve ter no máximo 255 caracteres.',
            'email.required' => 'Informe o e-mail.',
            'email.string' => 'O e-mail deve ser um texto.',
            'email.email' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter no máximo 255 caracteres.',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $previousEmail = $user->email;
            $user->fill($validated);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
                DB::table('password_reset_tokens')->where('email', $previousEmail)->delete();
            }

            $user->save();
        });

        return response()->json([
            'data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'message' => 'Acesso atualizado com sucesso.',
        ]);
    }

    public function destroy(Request $request, User $user)
    {
        $this->ensureMasterAdmin($request);

        if ($user->isMasterAdmin()) {
            abort(403, 'Não é permitido excluir o administrador master.');
        }

        DB::transaction(function () use ($user) {
            $companyIds = $user->ownedCompanies()->withTrashed()->pluck('id');
            $users = User::query()
                ->where('id', $user->id)
                ->orWhereIn('company_id', $companyIds)
                ->get();
            $userIds = $users->pluck('id');

            if ($users->contains(fn (User $affectedUser) => $affectedUser->isMasterAdmin())) {
                abort(409, 'Não é possível excluir uma empresa vinculada ao administrador master.');
            }

            if (Company::withTrashed()->whereIn('owner_id', $userIds)->whereNotIn('id', $companyIds)->exists()) {
                abort(409, 'Não é possível excluir este acesso porque outro usuário vinculado é proprietário de outra empresa.');
            }

            PersonalAccessToken::query()
                ->where('tokenable_type', User::class)
                ->whereIn('tokenable_id', $userIds)
                ->delete();
            DB::table('password_reset_tokens')->whereIn('email', $users->pluck('email'))->delete();

            User::query()->whereIn('company_id', $companyIds)->update(['company_id' => null]);
            Company::withTrashed()->whereIn('id', $companyIds)->forceDelete();
            User::query()->whereIn('id', $userIds)->delete();
        });

        return response()->json(['message' => 'Acesso e dados associados excluídos com sucesso.']);
    }

    private function ensureMasterAdmin(Request $request): void
    {
        if (! $request->user() || ! $request->user()->isMasterAdmin()) {
            abort(403, 'Acesso restrito ao administrador master.');
        }
    }
}

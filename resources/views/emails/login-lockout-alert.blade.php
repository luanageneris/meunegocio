<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alerta de segurança</title>
</head>
<body style="margin: 0; padding: 0; background: #ffffff; color: #1f2937; font-family: Arial, sans-serif;">
    <main style="width: 100%; margin: 0; background: #ffffff; overflow: hidden;">
        <header style="padding: 16px; background: linear-gradient(135deg, #f97316, #f59e0b); color: #ffffff;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                <img src="{{ url('/images/logo/email-logo.png') }}" alt="MEU NEGÓCIO" width="42" height="42" style="display: block; width: 42px; height: 42px; background: #ffffff; border-radius: 8px; padding: 3px;" />
                <strong style="font-size: 19px;">MEU NEGÓCIO</strong>
            </div>
            <h1 style="margin: 0; font-size: 22px;">Alerta de segurança</h1>
            <p style="margin: 6px 0 0;">Foram detectadas várias tentativas de acesso à sua conta.</p>
        </header>

        <section style="padding: 12px 16px; line-height: 1.45;">
            <p>Olá, {{ $user->name }}.</p>
            <p>O acesso foi temporariamente bloqueado após {{ $attemptCount }} tentativa(s) com senha incorreta.</p>

            <div style="margin: 12px 0; padding: 12px; border-radius: 6px; background: #f9fafb; border: 1px solid #e5e7eb;">
                <p style="margin: 0 0 8px;"><strong>Data e hora:</strong> {{ $lockedAt->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</p>
                <p style="margin: 0 0 8px;"><strong>Localização aproximada:</strong> {{ $location }}</p>
                <p style="margin: 0 0 8px;"><strong>Endereço IP:</strong> {{ $ipAddress }}</p>
                <p style="margin: 0 0 8px;"><strong>Navegador:</strong> {{ $browser }}</p>
                <p style="margin: 0;"><strong>Identificação informada pelo navegador:</strong> {{ $userAgent }}</p>
            </div>

            @if(count($attemptTimes) > 0)
                <p><strong>Tentativas registradas neste período:</strong></p>
                <ul>
                    @foreach($attemptTimes as $attemptTime)
                        <li>{{ $attemptTime }}</li>
                    @endforeach
                </ul>
            @endif

            <p>Se foi você e esqueceu a senha, use o link abaixo para criar uma nova senha:</p>
            <p style="margin: 16px 0; text-align: center;">
                <a href="{{ $resetUrl }}" style="display: inline-block; padding: 10px 20px; border-radius: 6px; background: #f97316; color: #ffffff; font-weight: 700; text-decoration: none;">Redefinir minha senha</a>
            </p>

            <p><strong>Este link expira em {{ $expiresAt->copy()->timezone(config('app.timezone'))->format('d/m/Y \à\s H:i:s') }} (24 horas) e só pode ser usado uma vez.</strong></p>
            <p>Se você não reconhece essas tentativas, não compartilhe este e-mail. Recomendamos redefinir a senha imediatamente.</p>
            <p style="font-size: 13px; color: #6b7280;">A localização é uma estimativa baseada no endereço IP e pode não indicar a posição exata.</p>
        </section>
    </main>
</body>
</html>

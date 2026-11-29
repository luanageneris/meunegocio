<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperação de acesso</title>
</head>
<body style="margin: 0; padding: 0; background: #ffffff; color: #1f2937; font-family: Arial, sans-serif;">
    <main style="width: 100%; margin: 0; background: #ffffff;">
        <header style="padding: 14px 16px; background: linear-gradient(135deg, #fb923c, #f59e0b); color: #ffffff;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <img src="{{ $logoUrl }}" alt="MEU NEGÓCIO" width="42" height="42" style="display: block; width: 42px; height: 42px;" />
                <strong style="font-size: 19px;">MEU NEGÓCIO</strong>
            </div>
        </header>

        <section style="padding: 16px; line-height: 1.45;">
            <h1 style="margin: 0 0 12px; font-size: 22px; color: #9a3412;">Recuperação de acesso</h1>
            <p style="margin: 0 0 12px;">Olá, {{ $userName }}.</p>
            <p style="margin: 0 0 12px;">Recebemos uma solicitação para redefinir a senha da sua conta.</p>

            <p style="margin: 20px 0; text-align: center;">
                <a href="{{ $resetUrl }}" style="display: inline-block; padding: 11px 20px; border-radius: 8px; background: #f97316; color: #ffffff; font-weight: 700; text-decoration: none;">Redefinir minha senha</a>
            </p>

            <div style="padding: 12px; border-left: 4px solid #f59e0b; background: #fff7ed; color: #7c2d12;">
                <p style="margin: 0 0 6px;"><strong>Este link é válido por 24 horas e só pode ser usado uma vez.</strong></p>
                <p style="margin: 0;">Expira em {{ $expiresAt }}.</p>
            </div>

            <p style="margin: 16px 0 0;">Se você não solicitou esta alteração, ignore este e-mail.</p>
            <p style="margin: 8px 0 0; font-size: 12px; color: #6b7280;">Por segurança, qualquer novo link invalida os links anteriores.</p>
        </section>
    </main>
</body>
</html>

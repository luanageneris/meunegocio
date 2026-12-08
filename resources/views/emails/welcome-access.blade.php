<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boas-vindas ao MEU NEGÓCIO</title>
</head>
<body style="margin: 0; padding: 0; background: #ffffff; color: #1f2937; font-family: Arial, sans-serif;">
    <main style="width: 100%; margin: 0; background: #ffffff;">
        <header style="padding: 14px 16px; background: linear-gradient(135deg, #fb923c, #f59e0b); color: #ffffff;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <img src="{{ $logoUrl }}" alt="MEU NEGÓCIO" width="42" height="42" style="display: block; width: 42px; height: 42px; background: #ffffff; border-radius: 8px; padding: 3px;" />
                <strong style="font-size: 19px;">MEU NEGÓCIO</strong>
            </div>
        </header>
        <section style="padding: 16px; line-height: 1.45;">
            <h1 style="margin: 0 0 12px; font-size: 22px; color: #9a3412;">Boas-vindas ao MEU NEGÓCIO!</h1>
            <p style="margin: 0 0 12px;">Olá, {{ $userName }}.</p>
            <p style="margin: 0 0 12px;">Seu acesso foi criado. Para escolher sua senha e começar, clique no botão abaixo.</p>
            <p style="margin: 20px 0; text-align: center;">
                <a href="{{ $resetUrl }}" style="display: inline-block; padding: 11px 20px; border-radius: 8px; background: #f97316; color: #ffffff; font-weight: 700; text-decoration: none;">Definir minha senha</a>
            </p>
            <div style="padding: 12px; border-left: 4px solid #f59e0b; background: #fff7ed; color: #7c2d12;">
                <p style="margin: 0;">Este link é válido por {{ $expiresMinutes }} minutos e só pode ser usado uma vez.</p>
            </div>
            <p style="margin: 16px 0 0;">Se você não esperava este convite, ignore este e-mail.</p>
        </section>
    </main>
</body>
</html>

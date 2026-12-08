<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alerta de segurança</title>
</head>
<body style="margin: 0; background: #ffffff; color: #1f2937; font-family: Arial, sans-serif;">
    <main>
        <header style="padding: 16px; background: linear-gradient(135deg, #f97316, #f59e0b); color: #ffffff;">
            <h1 style="margin: 0; font-size: 22px;">Alerta de segurança</h1>
        </header>
        <section style="padding: 16px; line-height: 1.5;">
            <p>Uma tentativa de acesso a um arquivo sensível foi bloqueada.</p>
            <p><strong>Tipo de arquivo:</strong> {{ $category }}</p>
            <p><strong>Método:</strong> {{ $method }}</p>
            <p><strong>Endereço IP:</strong> {{ $ipAddress ?: 'Não identificado' }}</p>
            <p><strong>Data e hora:</strong> {{ $attemptedAt->copy()->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</p>
            <p>Alertas para o mesmo IP e tipo de arquivo são limitados a um a cada 10 minutos.</p>
        </section>
    </main>
</body>
</html>

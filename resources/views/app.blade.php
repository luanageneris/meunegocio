<!DOCTYPE html>
<html lang="pt-BR" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: var(--background, #140902);
            }
        </style>

        {{-- Title is rendered by Inertia (SSR head or client); every page sets one via <Head>. --}}

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32">
        <link rel="icon" href="/favicon-16x16.png" type="image/png" sizes="16x16">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png" sizes="180x180">
        <link rel="manifest" href="/site.webmanifest">
        <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#140902" media="(prefers-color-scheme: dark)">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="description" content="Meu Negócio: plataforma de controle financeiro e comissões para pequenas empresas. Registre entradas e saídas, calcule comissões por colaborador e acompanhe o lucro diário, mensal e anual.">
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Meu Negócio">
        <meta property="og:locale" content="pt_BR">
        <meta property="og:title" content="Meu Negócio - Gestão Financeira e Comissões">
        <meta property="og:description" content="Registre entradas e saídas, calcule comissões por colaborador e acompanhe o lucro do seu negócio.">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ url('/favicon-512x512.png') }}">
        <meta name="twitter:card" content="summary">
        <meta name="twitter:title" content="Meu Negócio - Gestão Financeira e Comissões">
        <meta name="twitter:description" content="Registre entradas e saídas, calcule comissões por colaborador e acompanhe o lucro do seu negócio.">
        <meta name="twitter:image" content="{{ url('/favicon-512x512.png') }}">
        <meta name="robots" content="index,follow">
        <meta name="googlebot" content="index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1">

        @if (request()->routeIs('home'))
            {{-- '@'.'...' prevents Blade from compiling @context/@type as directives --}}
            <script type="application/ld+json">{!! json_encode([
                '@'.'context' => 'https://schema.org',
                '@'.'type' => 'SoftwareApplication',
                'name' => 'Meu Negócio',
                'url' => config('app.url'),
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
                'inLanguage' => 'pt-BR',
                'description' => 'Plataforma de controle financeiro e comissões para pequenas empresas: entradas, saídas, comissões por colaborador e lucro diário, mensal e anual.',
                'offers' => [
                    '@'.'type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'BRL',
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif

        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
        <Toaster />
    </body>
</html>

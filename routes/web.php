<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => false,
    ]);
})->name('home');

Route::get('/login', function () {
    return Inertia::render('auth/Login');
})->middleware('guest')->name('login');

Route::get('/auth/csrf-token', function () {
    return response()->json([
        'data' => [
            'token' => csrf_token(),
        ],
    ])->header('Cache-Control', 'no-store, private');
})->name('auth.csrf-token');

// Legacy URL kept for already-sent emails; the asset is now a static public file.
Route::redirect('/email-logo.svg', '/images/logo/email-logo.png', 301)->name('email.logo');

Route::redirect('/register', '/login');
Route::redirect('/registre-se', '/login');

Route::get('/admin/usuarios', function () {
    return Inertia::render('AdminUsers');
})->middleware(['auth:sanctum', 'verified', 'master.admin', 'prevent.auth.cache'])->name('admin.users');

Route::get('/admin/access-logs', function () {
    return Inertia::render('AccessLogs', [
        'securityAlertEmail' => config('mail.security_email'),
    ]);
})->middleware(['auth:sanctum', 'verified', 'master.admin', 'prevent.auth.cache'])->name('admin.access-logs');

// Setup de Empresa
Route::get('/setup-empresa', function () {
    return Inertia::render('SetupCompany');
})->middleware(['auth:sanctum', 'verified', 'prevent.auth.cache'])->name('setup.company');

// Painel Principal (legado -> redireciona para Dashboard)
Route::redirect('/painel', '/dashboard')->name('painel');

// Rotas privadas - require authentication
Route::middleware(['auth:sanctum', 'verified', 'prevent.auth.cache'])->group(function () {
    // Registros
    Route::get('/registros', function () {
        return Inertia::render('Registros');
    })->name('registros');

    Route::get('/oportunidades', function () {
        return Inertia::render('Oportunidades', [
            'today' => today()->toDateString(),
        ]);
    })->name('oportunidades');

    // Personalizar
    Route::get('/personalizar', function () {
        return Inertia::render('Customize');
    })->name('personalizar');

    // Minha conta
    Route::get('/minha-conta', function () {
        return Inertia::render('MinhaConta');
    })->name('minha-conta');

    // Colaboradores
    Route::get('/colaboradores', function () {
        return Inertia::render('Colaboradores');
    })->name('colaboradores');

    // Histórico (Auditoria)
    Route::get('/historico', function () {
        return Inertia::render('Historico');
    })->name('historico');
});

// Política de Privacidade (LGPD Brasil e Portugal)
Route::get('/politica-de-privacidade', function () {
    return Inertia::render('PoliticaPrivacidade');
})->name('politica-privacidade');

Route::get('/termos', function () {
    return Inertia::render('Termos');
})->name('termos');

Route::get('dashboard', function () {
    if (request()->user()->isMasterAdmin()) {
        return redirect()->route('admin.users');
    }

    return Inertia::render('Dashboard');
})->middleware(['auth:sanctum', 'verified', 'prevent.auth.cache'])->name('dashboard');

require __DIR__.'/settings.php';

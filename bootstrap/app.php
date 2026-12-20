<?php

use App\Http\Middleware\KlienAktif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['klien.aktif' => KlienAktif::class]);
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: [
            'midtrans/notifikasi',
            'internal/admin-reset',
            'login',
            'admin/login',
            'klien/login',
            'daftar',
            'klien/daftar',
            'logout',
            'klien/logout',
            'admin/logout',
        ]);

        $middleware->redirectGuestsTo(fn (Request $r) => match (true) {
            $r->is('admin', 'admin/*') => route('admin.login'),
            $r->is('klien', 'klien/*') => route('klien.login'),
            default => route('login'),
        });

        $middleware->redirectUsersTo(fn (Request $r) => match (true) {
            $r->is('admin/*') => route('admin.dashboard'),
            $r->is('klien/*') => route('klien.dashboard'),
            default => route('beranda'),
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

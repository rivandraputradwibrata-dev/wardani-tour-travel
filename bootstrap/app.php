<?php

use App\Http\Middleware\AdminAuth;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Route bantu deploy hanya dimuat kalau .env punya DEPLOY_TOKEN.
        // Di lokal token ini kosong, jadi route-nya tidak ada sama sekali.
        then: function () {
            if (env('DEPLOY_TOKEN')) {
                require base_path('routes/deploy.php');
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Di balik proxy/load balancer (Render, Railway, Nginx, Cloudflare),
        // TLS berakhir di proxy. Tanpa ini Laravel mengira request-nya http
        // sehingga URL form/aset bisa jadi http dan kena mixed content.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'admin.auth' => AdminAuth::class,
            'permission' => \App\Http\Middleware\Permission::class,
            'role' => \App\Http\Middleware\Role::class,
        ]);

        // Halaman HTML selalu segar di browser HP supaya ?v= CSS/JS terbaru
        // ikut terambil (lihat App\Http\Middleware\NoCacheHtml).
        $middleware->append(\App\Http\Middleware\NoCacheHtml::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

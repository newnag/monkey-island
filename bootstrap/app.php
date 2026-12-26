<?php

use App\Http\Middleware\EnsureRegistrationIsEnabled;
use App\Http\Middleware\ResolvePlayer;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\VerifyHumanSubmission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'resolve-player' => ResolvePlayer::class,
            'human' => VerifyHumanSubmission::class,
            'registration.enabled' => EnsureRegistrationIsEnabled::class,
        ]);

        // player_code is deliberately excluded from Laravel's automatic
        // cookie encryption so App\Services\PlayerCookieService can encrypt/
        // decrypt it itself with a graceful fallback for legacy plain-text
        // cookies (see that class's docblock). Every other cookie (session,
        // player_nickname, CSRF, ...) keeps the framework's default
        // encryption untouched.
        $middleware->encryptCookies(except: ['player_code']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

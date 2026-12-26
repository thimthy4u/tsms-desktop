<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\RecordNotFoundException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Exceptions\BackedEnumCaseNotFoundException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return tap(Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [SetLocale::class, HandleInertiaRequests::class]);
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->redirectGuestsTo('/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([
            AuthenticationException::class,
            AuthorizationException::class,
            BackedEnumCaseNotFoundException::class,
            HttpException::class,
            HttpResponseException::class,
            ModelNotFoundException::class,
            RecordNotFoundException::class,
            RecordsNotFoundException::class,
            TokenMismatchException::class,
            ValidationException::class,
        ]);
    })->create(), function (Application $app): void {
        // Desktop installs (AppImage, deb, Program Files) are read-only, so the
        // config, route, event and manifest caches Laravel writes on `artisan
        // optimize` must live in the writable per-user data directory.
        $environment = fn (string $key): mixed => $_ENV[$key] ?? $_SERVER[$key] ?? (getenv($key) ?: null);

        if (! filter_var($environment('NATIVEPHP_RUNNING'), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $userDataPath = $environment('NATIVEPHP_USER_DATA_PATH');

        if (! is_string($userDataPath) || $userDataPath === '') {
            return;
        }

        $cachePath = rtrim($userDataPath, '/\\').DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache';

        if (! is_dir($cachePath)) {
            @mkdir($cachePath, 0775, true);
        }

        foreach (['packages.php', 'services.php'] as $manifest) {
            $source = __DIR__.'/cache/'.$manifest;
            $target = $cachePath.DIRECTORY_SEPARATOR.$manifest;

            if (! is_file($target) && is_file($source)) {
                @copy($source, $target);
            }
        }

        // AppImage mounts at a randomized path on every launch, so caches that
        // embed absolute application paths must be rebuilt for the new mount.
        $basePath = $app->basePath();
        $markerPath = $cachePath.DIRECTORY_SEPARATOR.'app-path';
        $recordedBasePath = is_file($markerPath) ? trim((string) @file_get_contents($markerPath)) : null;

        if ($recordedBasePath !== $basePath) {
            foreach (['config.php', 'routes-v7.php', 'events.php'] as $staleCache) {
                @unlink($cachePath.DIRECTORY_SEPARATOR.$staleCache);
            }

            @file_put_contents($markerPath, $basePath);
        }

        $app->addAbsoluteCachePathPrefix($cachePath);

        $cacheFiles = [
            'APP_CONFIG_CACHE' => 'config.php',
            'APP_ROUTES_CACHE' => 'routes-v7.php',
            'APP_EVENTS_CACHE' => 'events.php',
            'APP_SERVICES_CACHE' => 'services.php',
            'APP_PACKAGES_CACHE' => 'packages.php',
        ];

        foreach ($cacheFiles as $key => $file) {
            $path = $cachePath.DIRECTORY_SEPARATOR.$file;

            $_ENV[$key] = $path;
            $_SERVER[$key] = $path;
            putenv($key.'='.$path);
        }
    });

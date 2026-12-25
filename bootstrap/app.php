<?php

use App\Exceptions\AdvisorException;
use App\Exceptions\RecruitmentException;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureProfileCompleted;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES', '*');

        if (is_string($trustedProxies)) {
            $trustedProxies = trim($trustedProxies);

            if ($trustedProxies === '') {
                $trustedProxies = null;
            } elseif ($trustedProxies !== '*' && str_contains($trustedProxies, ',')) {
                $trustedProxies = array_values(array_filter(array_map('trim', explode(',', $trustedProxies))));
            }
        }

        if ($trustedProxies !== null) {
            $middleware->trustProxies(at: $trustedProxies);
        }

        $middleware->appendToGroup('web', SecurityHeaders::class);

        $middleware->alias([
            'active' => EnsureAccountActive::class,
            'role' => EnsureRole::class,
            'profile.completed' => EnsureProfileCompleted::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if (! $request->expectsJson() && $request->hasSession()) {
                if ($request->routeIs('competitions.show')) {
                    $request->session()->flash(
                        'info',
                        'Silakan masuk terlebih dahulu untuk melihat detail lomba dan daftar tim yang tersedia.'
                    );
                } elseif ($request->routeIs('competitions.index')) {
                    $request->session()->flash(
                        'info',
                        'Silakan masuk terlebih dahulu untuk menjelajahi seluruh katalog lomba aktif.'
                    );
                } elseif (! $request->session()->has('info')) {
                    $request->session()->flash(
                        'info',
                        'Silakan masuk terlebih dahulu untuk melanjutkan.'
                    );
                }
            }

            return route('login');
        });

        $middleware->redirectUsersTo(fn (): string => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (RecruitmentException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with($e->flashLevel, $e->getMessage());
        });

        $exceptions->render(function (AdvisorException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with($e->flashLevel, $e->getMessage());
        });
    })->create();

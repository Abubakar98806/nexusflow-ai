<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ResolveWorkspace;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // There is no sign-in page to send guests to.
        $middleware->redirectGuestsTo(fn (): ?string => null);

        $middleware->alias([
            'workspace' => ResolveWorkspace::class,
            'role' => EnsureUserHasRole::class,
        ]);

        // Role first, then workspace, then route model binding: bound models are workspace-scoped.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ResolveWorkspace::class);
        $middleware->prependToPriorityList(before: ResolveWorkspace::class, prepend: EnsureUserHasRole::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Do not leak model class names (or the existence of other workspaces' records).
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($exception->getPrevious() instanceof ModelNotFoundException && $request->is('api/*')) {
                return response()->json(['message' => 'Resource not found.'], 404);
            }

            return null;
        });
    })->create();

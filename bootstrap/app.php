<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);

        $exceptions->dontReport([
            ValidationException::class,
            AuthenticationException::class,
            AuthorizationException::class,
            ModelNotFoundException::class,
        ]);

        $exceptions->renderable(function (ValidationException $e, $request): JsonResponse {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $e->errors(),
            ], 422);
        });

        $exceptions->renderable(function (AuthenticationException $e, $request): JsonResponse {
            return response()->json([
                'message' => 'Unauthenticated',
            ], 401);
        });

        $exceptions->renderable(function (AuthorizationException $e, $request): JsonResponse {
            return response()->json([
                'message' => 'Forbidden',
            ], 403);
        });

        $exceptions->renderable(function (ModelNotFoundException $e, $request): JsonResponse {
            return response()->json([
                'message' => 'Resource not found',
            ], 404);
        });

        $exceptions->renderable(function (HttpExceptionInterface $e, $request): JsonResponse {
            return response()->json([
                'message' => $e->getMessage() ?: 'HTTP error',
            ], $e->getStatusCode());
        });

        $exceptions->renderable(function (Throwable $e, $request): JsonResponse {
            return response()->json([
                'message' => app()->isProduction()
                    ? 'Internal server error'
                    : $e->getMessage(),
            ], 500);
        });
    })->create();

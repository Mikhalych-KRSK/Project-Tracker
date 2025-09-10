<?php

use App\Http\Resources\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($e instanceof AuthenticationException) {
                return new ApiResponse(
                    null,
                    'Требуется авторизация',
                    Response::HTTP_UNAUTHORIZED
                );
            }

            if ($e instanceof AccessDeniedHttpException) {
                return new ApiResponse(
                    null,
                    'Действие запрещено',
                    Response::HTTP_FORBIDDEN
                );
            }

            if ($e instanceof NotFoundHttpException) {
                return new ApiResponse(
                    null,
                    'Запись не найдена',
                    Response::HTTP_NOT_FOUND
                );
            }

            $code = $e->getCode();

            if (! is_int($code) || $code === 0) {
                $code = Response::HTTP_INTERNAL_SERVER_ERROR;
            }

            return new ApiResponse(
                null,
                $e->getMessage(),
                $code,
            );
        });
    })->create();

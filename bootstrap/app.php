<?php

use App\Http\Middleware\EnsureApiHeaders;
use App\Http\Middleware\CheckHotelAccess;
use App\Http\Middleware\LogReservationRequest;
use App\Http\Responses\ApiResponse;
use App\Support\LogContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
        $middleware->append(EnsureApiHeaders::class);
        $middleware->append(LogReservationRequest::class);
        $middleware->alias([
            'check_hotel_access' => CheckHotelAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Log automático de exceções para rastreamento em transações
        $exceptions->report(function (Throwable $e) {
            if ($e instanceof AuthenticationException) {
                return; // Skip - handled separately below
            }

            // Log de erro com contexto completo
            Log::channel('reservation')->error('Exception caught', array_merge([
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => collect($e->getTrace())->take(5)->toArray(), // Primeiras 5 linhas de trace
            ], LogContext::toArray()));
        });

        // Renderização customizada de exceções específicas
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiResponse::fail(errorMessage: 'unauthorized error', statusCode: 401);
            }
        });
    })->create();

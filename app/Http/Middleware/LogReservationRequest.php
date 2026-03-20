<?php

namespace App\Http\Middleware;

use App\Support\LogContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LogReservationRequest
{
    /**
     * Processa a request antes de ser enviada para o próximo middleware/handler
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Gera ou obtém correlation_id
        $correlationId = $request->header('X-Correlation-ID') ?? Str::uuid()->toString();
        LogContext::setCorrelationId($correlationId);

        // Define user_id se autenticado
        if ($request->user()) {
            LogContext::setUserId($request->user()->id);
        }

        // Define hotel_id se existir no request (via route parameter ou header)
        $hotelId = $request->route('hotel_id') ?? $request->header('X-Hotel-ID');
        if ($hotelId) {
            LogContext::setHotelId((int) $hotelId);
        }

        // Log de entrada
        Log::channel('reservation')->info('HTTP Request started', array_merge([
            'method' => $request->getMethod(),
            'path' => $request->getPathInfo(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ], LogContext::toArray()));

        // Captura tempo de início
        $startTime = microtime(true);

        // Processa a request
        $response = $next($request);

        // Calcula tempo de resposta
        $duration = microtime(true) - $startTime;

        // Log de saída
        Log::channel('reservation')->info('HTTP Request completed', array_merge([
            'method' => $request->getMethod(),
            'path' => $request->getPathInfo(),
            'status_code' => $response->getStatusCode(),
            'duration_ms' => round($duration * 1000, 2),
            'content_length' => strlen($response->getContent()),
        ], LogContext::toArray()));

        // Adiciona correlation_id ao header de resposta para rastreamento
        $response->header('X-Correlation-ID', LogContext::getCorrelationId());

        return $response;
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Str;

class LogContext
{
    private static string $correlationId;
    private static ?int $userId = null;
    private static ?int $hotelId = null;
    private static ?int $reservationId = null;
    private static float $startTime;

    /**
     * Inicializa o contexto de log com um novo Correlation ID
     */
    public static function initialize(): self
    {
        self::$correlationId = Str::uuid()->toString();
        self::$startTime = microtime(true);

        return new self();
    }

    /**
     * Define o Correlation ID (útil se vem de request header)
     */
    public static function setCorrelationId(string $correlationId): self
    {
        self::$correlationId = $correlationId;
        return new self();
    }

    /**
     * Define o ID do usuário autenticado
     */
    public static function setUserId(?int $userId): self
    {
        self::$userId = $userId;
        return new self();
    }

    /**
     * Define o ID do hotel (do contexto de autorização)
     */
    public static function setHotelId(?int $hotelId): self
    {
        self::$hotelId = $hotelId;
        return new self();
    }

    /**
     * Define o ID da reserva em processamento
     */
    public static function setReservationId(?int $reservationId): self
    {
        self::$reservationId = $reservationId;
        return new self();
    }

    /**
     * Obtém o Correlation ID atual
     */
    public static function getCorrelationId(): string
    {
        return self::$correlationId ?? self::initialize()->getCorrelationId();
    }

    /**
     * Obtém o ID do usuário
     */
    public static function getUserId(): ?int
    {
        return self::$userId;
    }

    /**
     * Obtém o ID do hotel
     */
    public static function getHotelId(): ?int
    {
        return self::$hotelId;
    }

    /**
     * Obtém o ID da reserva
     */
    public static function getReservationId(): ?int
    {
        return self::$reservationId;
    }

    /**
     * Tempo decorrido desde o início do contexto (em segundos)
     */
    public static function getElapsedTime(): float
    {
        return microtime(true) - (self::$startTime ?? microtime(true));
    }

    /**
     * Retorna o contexto como array estruturado para logging
     */
    public static function toArray(): array
    {
        return array_filter([
            'correlation_id' => self::getCorrelationId(),
            'user_id' => self::$userId,
            'hotel_id' => self::$hotelId,
            'reservation_id' => self::$reservationId,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Reseta o contexto (útil em testes)
     */
    public static function reset(): void
    {
        self::$correlationId = '';
        self::$userId = null;
        self::$hotelId = null;
        self::$reservationId = null;
        self::$startTime = microtime(true);
    }

    /**
     * Retorna representação string do contexto
     */
    public function __toString(): string
    {
        return json_encode(self::toArray(), JSON_UNESCAPED_UNICODE);
    }
}

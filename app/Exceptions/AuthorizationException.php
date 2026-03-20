<?php

namespace App\Exceptions;

use Exception;

class AuthorizationException extends Exception
{
    public function __construct(string $message = 'Unauthorized', int $statusCode = 403)
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
    }

    public int $statusCode = 403;

    public function render()
    {
        return response()->json([
            'status' => 'fail',
            'message' => $this->message,
        ], $this->statusCode);
    }
}

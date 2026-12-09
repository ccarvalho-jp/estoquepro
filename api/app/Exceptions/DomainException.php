<?php

namespace App\Exceptions;

use Exception;

/**
 * Erro de regra de negócio com código estável para o envelope da API.
 */
class DomainException extends Exception
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly array $details = [],
        public readonly int $status = 422,
    ) {
        parent::__construct($message);
    }
}

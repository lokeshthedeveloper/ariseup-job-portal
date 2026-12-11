<?php

namespace App\Exceptions;

use RuntimeException;

class QuotaExceededException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'QUOTA_EXCEEDED',
        public readonly int $statusCode = 422,
    ) {
        parent::__construct($message);
    }
}

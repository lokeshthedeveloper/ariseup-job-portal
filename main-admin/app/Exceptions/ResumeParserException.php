<?php

namespace App\Exceptions;

use RuntimeException;

class ResumeParserException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'RESUME_PARSE_ERROR',
        public readonly bool $retryable = true,
        public readonly ?int $httpStatus = null,
    ) {
        parent::__construct($message);
    }
}

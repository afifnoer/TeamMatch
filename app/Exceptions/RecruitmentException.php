<?php

namespace App\Exceptions;

use RuntimeException;

class RecruitmentException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $flashType = 'error',
    ) {
        parent::__construct($message);
    }
}

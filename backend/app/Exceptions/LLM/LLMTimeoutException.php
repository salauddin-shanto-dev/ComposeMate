<?php

declare(strict_types=1);

namespace App\Exceptions\LLM;

use Throwable;

final class LLMTimeoutException extends LLMException
{
    public function __construct(
        string $message = 'The AI service took too long to respond. Please try again.',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function statusCode(): int
    {
        return 504;
    }

    public function errorCode(): string
    {
        return 'PROVIDER_TIMEOUT';
    }
}

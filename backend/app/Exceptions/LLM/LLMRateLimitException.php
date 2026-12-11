<?php

declare(strict_types=1);

namespace App\Exceptions\LLM;

use Throwable;

final class LLMRateLimitException extends LLMException
{
    public function __construct(
        string $message = 'The AI service is currently rate limited. Please try again shortly.',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function statusCode(): int
    {
        return 429;
    }

    public function errorCode(): string
    {
        return 'RATE_LIMIT_EXCEEDED';
    }
}

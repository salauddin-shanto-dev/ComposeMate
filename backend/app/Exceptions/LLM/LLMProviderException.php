<?php

declare(strict_types=1);

namespace App\Exceptions\LLM;

use Throwable;

final class LLMProviderException extends LLMException
{
    public function __construct(
        string $message = 'The AI service failed to process the request. Please try again.',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function statusCode(): int
    {
        return 502;
    }

    public function errorCode(): string
    {
        return 'PROVIDER_ERROR';
    }
}

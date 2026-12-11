<?php

declare(strict_types=1);

namespace App\Exceptions\LLM;

use Throwable;

final class LLMConfigurationException extends LLMException
{
    public function __construct(
        string $message = 'The AI service is not properly configured.',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function statusCode(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'SERVICE_MISCONFIGURED';
    }
}

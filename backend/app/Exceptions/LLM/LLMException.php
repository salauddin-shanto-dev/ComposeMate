<?php

declare(strict_types=1);

namespace App\Exceptions\LLM;

use RuntimeException;

abstract class LLMException extends RuntimeException
{
    abstract public function statusCode(): int;

    abstract public function errorCode(): string;

    public function publicMessage(): string
    {
        return $this->getMessage();
    }
}

<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class LLMOptionsDTO
{
    public function __construct(
        public ?float $temperature = null,
        public ?int $maxTokens = null,
    ) {}
}

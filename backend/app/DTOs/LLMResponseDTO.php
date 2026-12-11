<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class LLMResponseDTO
{
    public function __construct(
        public string $content,
        public string $provider,
        public string $model,
        public ?int $promptTokens = null,
        public ?int $completionTokens = null,
        public ?string $finishReason = null,
    ) {}
}

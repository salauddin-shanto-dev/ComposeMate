<?php

declare(strict_types=1);

namespace App\Services\LLM\Contracts;

use App\DTOs\LLMOptionsDTO;
use App\DTOs\LLMResponseDTO;
use App\Exceptions\LLM\LLMException;

interface LLMServiceInterface
{
    /**
     * Generate a text completion from a system prompt and user prompt.
     *
     * @throws LLMException
     */
    public function generate(
        string $systemPrompt,
        string $userPrompt,
        ?LLMOptionsDTO $options = null,
    ): LLMResponseDTO;
}

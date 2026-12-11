<?php

declare(strict_types=1);

namespace App\Actions\Writing;

use App\DTOs\LLMResponseDTO;
use App\DTOs\WritingRequestDTO;
use App\Services\LLM\Contracts\LLMServiceInterface;
use App\Services\Writing\PromptBuilder;

final readonly class ProcessWritingAction
{
    public function __construct(
        private PromptBuilder $promptBuilder,
        private LLMServiceInterface $llm,
    ) {}

    public function execute(WritingRequestDTO $request): LLMResponseDTO
    {
        $prompts = $this->promptBuilder->build($request);

        return $this->llm->generate(
            systemPrompt: $prompts['system'],
            userPrompt: $prompts['user'],
        );
    }
}

<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TaskType;
use App\Enums\Tone;
use App\Enums\WritingOperation;

final readonly class WritingRequestDTO
{
    public function __construct(
        public WritingOperation $operation,
        public string $inputText,
        public string $language,
        public ?TaskType $taskType = null,
        public ?Tone $tone = null,
        public ?string $additionalInstructions = null,
    ) {}
}

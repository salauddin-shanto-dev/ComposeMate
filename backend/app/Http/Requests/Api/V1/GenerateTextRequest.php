<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\DTOs\WritingRequestDTO;
use App\Enums\TaskType;
use App\Enums\Tone;
use App\Enums\WritingOperation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GenerateTextRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'task_type' => ['required', 'string', Rule::enum(TaskType::class)],
            'context' => ['required', 'string', 'min:10', 'max:4000'],
            'tone' => ['required', 'string', Rule::enum(Tone::class)],
            'language' => ['required', 'string', 'min:1', 'max:50'],
            'additional_instructions' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function toDTO(): WritingRequestDTO
    {
        /** @var array{task_type: string, context: string, tone: string, language: string, additional_instructions?: ?string} $validated */
        $validated = $this->validated();

        return new WritingRequestDTO(
            operation: WritingOperation::Generate,
            inputText: $validated['context'],
            language: $validated['language'],
            taskType: TaskType::from($validated['task_type']),
            tone: Tone::from($validated['tone']),
            additionalInstructions: $validated['additional_instructions'] ?? null,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\DTOs\WritingRequestDTO;
use App\Enums\WritingOperation;
use Illuminate\Foundation\Http\FormRequest;

final class ImproveTextRequest extends FormRequest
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
            'text' => ['required', 'string', 'min:5', 'max:4000'],
            'language' => ['required', 'string', 'min:1', 'max:50'],
            'additional_instructions' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function toDTO(): WritingRequestDTO
    {
        /** @var array{text: string, language: string, additional_instructions?: ?string} $validated */
        $validated = $this->validated();

        return new WritingRequestDTO(
            operation: WritingOperation::Improve,
            inputText: $validated['text'],
            language: $validated['language'],
            additionalInstructions: $validated['additional_instructions'] ?? null,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Writing\ProcessWritingAction;
use App\DTOs\LLMResponseDTO;
use App\Enums\WritingOperation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\GenerateTextRequest;
use App\Http\Requests\Api\V1\ImproveTextRequest;
use App\Http\Requests\Api\V1\RewriteTextRequest;
use Illuminate\Http\JsonResponse;

final class WritingAssistantController extends Controller
{
    public function generate(GenerateTextRequest $request, ProcessWritingAction $action): JsonResponse
    {
        $response = $action->execute($request->toDTO());

        return $this->formatResponse(WritingOperation::Generate, $response);
    }

    public function rewrite(RewriteTextRequest $request, ProcessWritingAction $action): JsonResponse
    {
        $response = $action->execute($request->toDTO());

        return $this->formatResponse(WritingOperation::Rewrite, $response);
    }

    public function improve(ImproveTextRequest $request, ProcessWritingAction $action): JsonResponse
    {
        $response = $action->execute($request->toDTO());

        return $this->formatResponse(WritingOperation::Improve, $response);
    }

    private function formatResponse(WritingOperation $operation, LLMResponseDTO $response): JsonResponse
    {
        return response()->json([
            'data' => [
                'operation' => $operation->value,
                'output' => $response->content,
                'meta' => [
                    'provider' => $response->provider,
                    'model' => $response->model,
                    'usage' => [
                        'prompt_tokens' => $response->promptTokens,
                        'completion_tokens' => $response->completionTokens,
                    ],
                ],
            ],
        ]);
    }
}

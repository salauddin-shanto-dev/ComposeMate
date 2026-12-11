import type {
  ApiErrorBody,
  GenerateTextPayload,
  ImproveTextPayload,
  RewriteTextPayload,
  WritingApiErrorResponse,
  WritingApiSuccessResponse,
  WritingFormValues,
  WritingResponseData,
} from '../types/writing';

const DEFAULT_API_BASE_URL = 'http://127.0.0.1:8000';

const API_BASE_URL = (
  (import.meta.env.VITE_API_BASE_URL as string | undefined)?.trim() ||
  DEFAULT_API_BASE_URL
).replace(/\/+$/, '');

export class WritingApiError extends Error {
  public readonly code: string;
  public readonly status: number;
  public readonly details?: Record<string, string[]>;

  constructor(
    code: string,
    message: string,
    status: number,
    details?: Record<string, string[]>,
  ) {
    super(message);
    this.name = 'WritingApiError';
    this.code = code;
    this.status = status;
    this.details = details;
  }

  public toErrorBody(): ApiErrorBody {
    return {
      code: this.code,
      message: this.message,
      details: this.details,
    };
  }
}

async function postWritingEndpoint<TPayload>(
  path: string,
  payload: TPayload,
  signal?: AbortSignal,
): Promise<WritingResponseData> {
  let response: Response;

  try {
    response = await fetch(`${API_BASE_URL}${path}`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(payload),
      signal,
    });
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') {
      throw error;
    }

    throw new WritingApiError(
      'NETWORK_ERROR',
      'Unable to reach the ComposeMate API. Check that the backend server is running.',
      0,
    );
  }

  let parsedBody: unknown = null;

  try {
    parsedBody = await response.json();
  } catch {
    parsedBody = null;
  }

  if (!response.ok) {
    const errorPayload = parsedBody as Partial<WritingApiErrorResponse> | null;
    const apiError = errorPayload?.error;

    throw new WritingApiError(
      apiError?.code ?? 'REQUEST_FAILED',
      apiError?.message ?? 'Something went wrong while processing your request.',
      response.status,
      apiError?.details,
    );
  }

  const successPayload = parsedBody as Partial<WritingApiSuccessResponse> | null;

  if (!successPayload?.data || typeof successPayload.data.output !== 'string') {
    throw new WritingApiError(
      'INVALID_RESPONSE',
      'The server returned an unexpected response format.',
      response.status,
    );
  }

  return successPayload.data;
}

export function generateText(
  payload: GenerateTextPayload,
  signal?: AbortSignal,
): Promise<WritingResponseData> {
  return postWritingEndpoint('/api/v1/ai/generate', payload, signal);
}

export function rewriteText(
  payload: RewriteTextPayload,
  signal?: AbortSignal,
): Promise<WritingResponseData> {
  return postWritingEndpoint('/api/v1/ai/rewrite', payload, signal);
}

export function improveText(
  payload: ImproveTextPayload,
  signal?: AbortSignal,
): Promise<WritingResponseData> {
  return postWritingEndpoint('/api/v1/ai/improve', payload, signal);
}

export function submitWritingRequest(
  values: WritingFormValues,
  signal?: AbortSignal,
): Promise<WritingResponseData> {
  const trimmedInstructions = values.additionalInstructions.trim();
  const optionalInstructions =
    trimmedInstructions.length > 0 ? trimmedInstructions : undefined;

  switch (values.operation) {
    case 'generate':
      return generateText(
        {
          task_type: values.taskType,
          context: values.inputText.trim(),
          tone: values.tone,
          language: values.language,
          additional_instructions: optionalInstructions,
        },
        signal,
      );

    case 'rewrite':
      return rewriteText(
        {
          text: values.inputText.trim(),
          tone: values.tone,
          language: values.language,
          additional_instructions: optionalInstructions,
        },
        signal,
      );

    case 'improve':
      return improveText(
        {
          text: values.inputText.trim(),
          language: values.language,
          additional_instructions: optionalInstructions,
        },
        signal,
      );
  }
}

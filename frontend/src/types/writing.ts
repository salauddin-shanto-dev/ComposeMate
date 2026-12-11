export type WritingOperation = 'generate' | 'rewrite' | 'improve';

export type TaskType =
  | 'professional_email'
  | 'workplace_message'
  | 'job_application'
  | 'customer_support';

export type Tone =
  | 'professional'
  | 'friendly'
  | 'concise'
  | 'formal'
  | 'persuasive'
  | 'empathetic';

export interface GenerateTextPayload {
  task_type: TaskType;
  context: string;
  tone: Tone;
  language: string;
  additional_instructions?: string;
}

export interface RewriteTextPayload {
  text: string;
  tone: Tone;
  language: string;
  additional_instructions?: string;
}

export interface ImproveTextPayload {
  text: string;
  language: string;
  additional_instructions?: string;
}

export interface WritingFormValues {
  operation: WritingOperation;
  taskType: TaskType;
  tone: Tone;
  language: string;
  inputText: string;
  additionalInstructions: string;
}

export interface WritingUsageMeta {
  prompt_tokens: number | null;
  completion_tokens: number | null;
}

export interface WritingResponseData {
  operation: WritingOperation;
  output: string;
  meta: {
    provider: string;
    model: string;
    usage: WritingUsageMeta;
  };
}

export interface WritingApiSuccessResponse {
  data: WritingResponseData;
}

export interface ApiErrorBody {
  code: string;
  message: string;
  details?: Record<string, string[]>;
}

export interface WritingApiErrorResponse {
  error: ApiErrorBody;
}

export interface SelectOption<T extends string> {
  value: T;
  label: string;
}

export const OPERATION_OPTIONS: ReadonlyArray<{
  value: WritingOperation;
  label: string;
  description: string;
}> = [
  {
    value: 'generate',
    label: 'Generate',
    description: 'Draft new text from scratch with context, task type, and tone.',
  },
  {
    value: 'rewrite',
    label: 'Rewrite',
    description: 'Transform existing text into a new tone while keeping its meaning.',
  },
  {
    value: 'improve',
    label: 'Improve',
    description: 'Fix spelling, grammar, clarity, and readability without altering intent.',
  },
];

export const TASK_TYPE_OPTIONS: ReadonlyArray<SelectOption<TaskType>> = [
  { value: 'professional_email', label: 'Professional Email' },
  { value: 'workplace_message', label: 'Workplace Message' },
  { value: 'job_application', label: 'Job Application' },
  { value: 'customer_support', label: 'Customer Support' },
];

export const TONE_OPTIONS: ReadonlyArray<SelectOption<Tone>> = [
  { value: 'professional', label: 'Professional' },
  { value: 'friendly', label: 'Friendly' },
  { value: 'concise', label: 'Concise' },
  { value: 'formal', label: 'Formal' },
  { value: 'persuasive', label: 'Persuasive' },
  { value: 'empathetic', label: 'Empathetic' },
];

export const LANGUAGE_OPTIONS: ReadonlyArray<string> = [
  'English',
  'Spanish',
  'French',
  'German',
  'Bengali',
  'Hindi',
  'Japanese',
];

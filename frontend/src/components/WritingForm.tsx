import type { FormEvent } from 'react';
import {
  LANGUAGE_OPTIONS,
  OPERATION_OPTIONS,
  TASK_TYPE_OPTIONS,
  TONE_OPTIONS,
  type ApiErrorBody,
  type TaskType,
  type Tone,
  type WritingFormValues,
  type WritingOperation,
} from '../types/writing';

const MAX_INPUT_LENGTH = 4000;
const MAX_INSTRUCTIONS_LENGTH = 500;

interface WritingFormProps {
  values: WritingFormValues;
  isLoading: boolean;
  error: ApiErrorBody | null;
  onChange: (nextValues: WritingFormValues) => void;
  onSubmit: (values: WritingFormValues) => void;
}

export function WritingForm({
  values,
  isLoading,
  error,
  onChange,
  onSubmit,
}: WritingFormProps) {
  const activeOperation = OPERATION_OPTIONS.find(
    (option) => option.value === values.operation,
  );

  const isGenerate = values.operation === 'generate';
  const showTone = values.operation === 'generate' || values.operation === 'rewrite';
  const minInputLength = isGenerate ? 10 : 5;
  const trimmedLength = values.inputText.trim().length;
  const canSubmit = !isLoading && trimmedLength >= minInputLength;

  const updateField = <K extends keyof WritingFormValues>(
    field: K,
    value: WritingFormValues[K],
  ) => {
    onChange({
      ...values,
      [field]: value,
    });
  };

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (!canSubmit) {
      return;
    }
    onSubmit(values);
  };

  const inputFieldKey = isGenerate ? 'context' : 'text';
  const fieldErrors = error?.details ?? {};

  return (
    <section className="panel" aria-label="Writing input">
      <div className="mode-tabs" role="tablist" aria-label="Writing mode">
        {OPERATION_OPTIONS.map((option) => {
          const isActive = values.operation === option.value;
          return (
            <button
              key={option.value}
              type="button"
              role="tab"
              aria-selected={isActive}
              className={`mode-tab ${isActive ? 'is-active' : ''}`}
              onClick={() => updateField('operation', option.value as WritingOperation)}
            >
              {option.label}
            </button>
          );
        })}
      </div>

      {activeOperation && (
        <p className="mode-description">{activeOperation.description}</p>
      )}

      {error && (
        <div className="error-banner" role="alert">
          <div className="error-banner-title">
            <span>{error.message}</span>
            <code className="error-code">{error.code}</code>
          </div>
          {Object.keys(fieldErrors).length > 0 && (
            <ul className="error-list">
              {Object.entries(fieldErrors).map(([field, messages]) =>
                messages.map((message, index) => (
                  <li key={`${field}-${index}`}>{message}</li>
                )),
              )}
            </ul>
          )}
        </div>
      )}

      <form className="writing-form" onSubmit={handleSubmit} noValidate>
        <div className="form-grid">
          {isGenerate && (
            <div className="form-field">
              <label htmlFor="task-type">Task Type</label>
              <select
                id="task-type"
                value={values.taskType}
                onChange={(event) =>
                  updateField('taskType', event.target.value as TaskType)
                }
              >
                {TASK_TYPE_OPTIONS.map((option) => (
                  <option key={option.value} value={option.value}>
                    {option.label}
                  </option>
                ))}
              </select>
            </div>
          )}

          {showTone && (
            <div className="form-field">
              <label htmlFor="tone">Tone</label>
              <select
                id="tone"
                value={values.tone}
                onChange={(event) => updateField('tone', event.target.value as Tone)}
              >
                {TONE_OPTIONS.map((option) => (
                  <option key={option.value} value={option.value}>
                    {option.label}
                  </option>
                ))}
              </select>
            </div>
          )}

          <div className="form-field">
            <label htmlFor="language">Language</label>
            <select
              id="language"
              value={values.language}
              onChange={(event) => updateField('language', event.target.value)}
            >
              {LANGUAGE_OPTIONS.map((language) => (
                <option key={language} value={language}>
                  {language}
                </option>
              ))}
            </select>
          </div>
        </div>

        <div className="form-field">
          <div className="label-row">
            <label htmlFor="input-text">
              {isGenerate ? 'Context / Prompt' : 'Text to Process'}
            </label>
            <span className="char-count">
              {values.inputText.length} / {MAX_INPUT_LENGTH}
            </span>
          </div>
          <textarea
            id="input-text"
            rows={7}
            maxLength={MAX_INPUT_LENGTH}
            value={values.inputText}
            onChange={(event) => updateField('inputText', event.target.value)}
            placeholder={
              isGenerate
                ? 'e.g., Follow up with the hiring manager 5 days after a backend engineer interview...'
                : values.operation === 'rewrite'
                  ? 'Paste the text you want to rewrite in a different tone...'
                  : 'Paste the text you want checked for grammar, spelling, and clarity...'
            }
            aria-invalid={Boolean(fieldErrors[inputFieldKey])}
            required
          />
          {trimmedLength > 0 && trimmedLength < minInputLength && (
            <span className="field-hint">
              Please enter at least {minInputLength} characters.
            </span>
          )}
        </div>

        <div className="form-field">
          <div className="label-row">
            <label htmlFor="additional-instructions">
              Additional Instructions <span className="optional-tag">(Optional)</span>
            </label>
            <span className="char-count">
              {values.additionalInstructions.length} / {MAX_INSTRUCTIONS_LENGTH}
            </span>
          </div>
          <input
            id="additional-instructions"
            type="text"
            maxLength={MAX_INSTRUCTIONS_LENGTH}
            value={values.additionalInstructions}
            onChange={(event) =>
              updateField('additionalInstructions', event.target.value)
            }
            placeholder="e.g., Keep it under 120 words, mention next Tuesday morning..."
          />
        </div>

        <div className="form-actions">
          <button type="submit" className="btn btn-primary" disabled={!canSubmit}>
            {isLoading
              ? 'Working...'
              : isGenerate
                ? 'Generate Text'
                : values.operation === 'rewrite'
                  ? 'Rewrite Text'
                  : 'Improve Text'}
          </button>
        </div>
      </form>
    </section>
  );
}

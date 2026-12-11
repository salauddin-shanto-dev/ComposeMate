import { useCallback, useEffect, useRef, useState } from 'react';
import './App.css';
import { submitWritingRequest, WritingApiError } from './api/writingApi';
import { OutputPanel } from './components/OutputPanel';
import { WritingForm } from './components/WritingForm';
import type {
  ApiErrorBody,
  WritingFormValues,
  WritingResponseData,
} from './types/writing';

const INITIAL_FORM_VALUES: WritingFormValues = {
  operation: 'generate',
  taskType: 'professional_email',
  tone: 'professional',
  language: 'English',
  inputText: '',
  additionalInstructions: '',
};

export function App() {
  const [formValues, setFormValues] =
    useState<WritingFormValues>(INITIAL_FORM_VALUES);
  const [lastSubmittedValues, setLastSubmittedValues] =
    useState<WritingFormValues | null>(null);
  const [result, setResult] = useState<WritingResponseData | null>(null);
  const [error, setError] = useState<ApiErrorBody | null>(null);
  const [isLoading, setIsLoading] = useState(false);

  const abortControllerRef = useRef<AbortController | null>(null);

  useEffect(() => {
    return () => {
      abortControllerRef.current?.abort();
    };
  }, []);

  const runRequest = useCallback(async (values: WritingFormValues) => {
    abortControllerRef.current?.abort();

    const controller = new AbortController();
    abortControllerRef.current = controller;

    setIsLoading(true);
    setError(null);
    setLastSubmittedValues(values);

    try {
      const data = await submitWritingRequest(values, controller.signal);

      if (abortControllerRef.current === controller) {
        setResult(data);
      }
    } catch (caughtError) {
      if (caughtError instanceof DOMException && caughtError.name === 'AbortError') {
        return;
      }

      if (abortControllerRef.current !== controller) {
        return;
      }

      if (caughtError instanceof WritingApiError) {
        setError(caughtError.toErrorBody());
      } else {
        setError({
          code: 'UNEXPECTED_ERROR',
          message: 'An unexpected error occurred. Please try again.',
        });
      }
    } finally {
      if (abortControllerRef.current === controller) {
        setIsLoading(false);
      }
    }
  }, []);

  const handleFormChange = useCallback((nextValues: WritingFormValues) => {
    setFormValues((previous) => {
      if (previous.operation !== nextValues.operation) {
        setError(null);
      }
      return nextValues;
    });
  }, []);

  const handleSubmit = useCallback(
    (values: WritingFormValues) => {
      void runRequest(values);
    },
    [runRequest],
  );

  const handleRegenerate = useCallback(() => {
    if (!lastSubmittedValues) {
      return;
    }
    void runRequest(lastSubmittedValues);
  }, [lastSubmittedValues, runRequest]);

  return (
    <div className="app-shell">
      <header className="app-header">
        <div className="app-title-row">
          <h1>ComposeMate</h1>
          <span className="badge">AI Writing Assistant</span>
        </div>
        <p className="app-subtitle">
          Generate, rewrite, or improve text with a clean, stateless, provider-independent API.
        </p>
      </header>

      <main className="workspace-grid">
        <WritingForm
          values={formValues}
          isLoading={isLoading}
          error={error}
          onChange={handleFormChange}
          onSubmit={handleSubmit}
        />

        <OutputPanel
          result={result}
          isLoading={isLoading}
          canRegenerate={lastSubmittedValues !== null}
          onRegenerate={handleRegenerate}
        />
      </main>
    </div>
  );
}

export default App;

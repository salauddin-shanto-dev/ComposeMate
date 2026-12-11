import { useEffect, useState } from 'react';
import type { WritingResponseData } from '../types/writing';

interface OutputPanelProps {
  result: WritingResponseData | null;
  isLoading: boolean;
  canRegenerate: boolean;
  onRegenerate: () => void;
}

export function OutputPanel({
  result,
  isLoading,
  canRegenerate,
  onRegenerate,
}: OutputPanelProps) {
  const [copied, setCopied] = useState(false);

  useEffect(() => {
    setCopied(false);
  }, [result?.output]);

  useEffect(() => {
    if (!copied) {
      return;
    }

    const timeoutId = window.setTimeout(() => {
      setCopied(false);
    }, 2000);

    return () => window.clearTimeout(timeoutId);
  }, [copied]);

  const handleCopy = async () => {
    if (!result?.output) {
      return;
    }

    try {
      await navigator.clipboard.writeText(result.output);
      setCopied(true);
    } catch {
      setCopied(false);
    }
  };

  return (
    <section className="panel output-panel" aria-label="Generated output">
      <div className="output-header">
        <div>
          <h2>Output</h2>
          {result && (
            <p className="output-meta">
              {result.meta.provider} / {result.meta.model}
              {result.meta.usage.prompt_tokens !== null &&
                result.meta.usage.completion_tokens !== null && (
                  <>
                    {' '}
                    · {result.meta.usage.prompt_tokens} in /{' '}
                    {result.meta.usage.completion_tokens} out tokens
                  </>
                )}
            </p>
          )}
        </div>

        <div className="output-actions">
          <button
            type="button"
            className="btn btn-secondary"
            onClick={onRegenerate}
            disabled={!canRegenerate}
          >
            {isLoading ? 'Regenerating...' : 'Regenerate'}
          </button>
          <button
            type="button"
            className="btn btn-secondary"
            onClick={handleCopy}
            disabled={!result?.output || isLoading}
          >
            {copied ? 'Copied!' : 'Copy'}
          </button>
        </div>
      </div>

      <div className="output-body" aria-live="polite">
        {isLoading && (
          <div className="output-loading">
            <span className="spinner" aria-hidden="true" />
            <span>Generating response...</span>
          </div>
        )}

        {!isLoading && !result && (
          <div className="output-empty">
            <p>Your generated, rewritten, or improved text will appear here.</p>
          </div>
        )}

        {result && (
          <div className={`output-text ${isLoading ? 'is-dimmed' : ''}`}>
            {result.output}
          </div>
        )}
      </div>
    </section>
  );
}

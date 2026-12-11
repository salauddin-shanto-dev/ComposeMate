import { useState } from 'react';
import './App.css';
import { OutputPanel } from './components/OutputPanel';
import { WritingForm } from './components/WritingForm';
import type { WritingFormValues } from './types/writing';

const INITIAL_FORM_VALUES: WritingFormValues = {
  operation: 'generate',
  taskType: 'professional_email',
  tone: 'professional',
  language: 'English',
  inputText: '',
  additionalInstructions: '',
};

export function App() {
  const [formValues, setFormValues] = useState<WritingFormValues>(INITIAL_FORM_VALUES);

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
          isLoading={false}
          error={null}
          onChange={setFormValues}
          onSubmit={() => {}}
        />

        <OutputPanel
          result={null}
          isLoading={false}
          canRegenerate={false}
          onRegenerate={() => {}}
        />
      </main>
    </div>
  );
}

export default App;

# ComposeMate — API Contracts

Base path: `/api/v1/ai`  
Headers required: `Accept: application/json`, `Content-Type: application/json`

## 1. Supported Enums
- **TaskType (`task_type`):** `professional_email`, `workplace_message`, `job_application`, `customer_support`
- **Tone (`tone`):** `professional`, `friendly`, `concise`, `formal`, `persuasive`, `empathetic`
- **WritingOperation:** `generate`, `rewrite`, `improve`

## 2. Endpoints

### `POST /api/v1/ai/generate`
Generates new text from scratch.
```json
{
  "task_type": "professional_email",
  "context": "Follow up with hiring manager 5 days after a backend interview.",
  "tone": "professional",
  "language": "English",
  "additional_instructions": "Keep it under 120 words."
}
```
Validation:
- `task_type`: required, valid `TaskType` enum
- `context`: required, string, min:10, max:4000
- `tone`: required, valid `Tone` enum
- `language`: required, string, max:50
- `additional_instructions`: nullable, string, max:500

### `POST /api/v1/ai/rewrite`
Rewrites existing text in a new tone while preserving meaning.
```json
{
  "text": "Hey, I can't make the meeting today, super busy with bugs.",
  "tone": "formal",
  "language": "English",
  "additional_instructions": "Offer to reschedule for tomorrow morning."
}
```
Validation:
- `text`: required, string, min:5, max:4000
- `tone`: required, valid `Tone` enum
- `language`: required, string, max:50
- `additional_instructions`: nullable, string, max:500

### `POST /api/v1/ai/improve`
Improves grammar, spelling, clarity, and readability without changing intent.
```json
{
  "text": "Their going to deployed the hotfix yesterday but server was crash.",
  "language": "English",
  "additional_instructions": "Preserve casual tone."
}
```
Validation:
- `text`: required, string, min:5, max:4000
- `language`: required, string, max:50
- `additional_instructions`: nullable, string, max:500

## 3. Standardized Responses

### Success (`200 OK`)
```json
{
  "data": {
    "operation": "generate",
    "output": "Subject: Following Up — Backend Engineer Interview\n\nHi...",
    "meta": {
      "provider": "gemini",
      "model": "gemini-2.5-flash",
      "usage": {
        "prompt_tokens": 94,
        "completion_tokens": 112
      }
    }
  }
}
```

### Error Format
```json
{
  "error": {
    "code": "PROVIDER_TIMEOUT",
    "message": "The AI service took too long to respond. Please try again."
  }
}
```

### Error Status Mapping
| HTTP | `error.code` | Trigger |
|---|---|---|
| `422` | `VALIDATION_ERROR` | Form Request validation failure (include `details` with field errors) |
| `429` | `RATE_LIMIT_EXCEEDED` | Laravel throttle limit or upstream HTTP 429 |
| `502` | `PROVIDER_ERROR` | Upstream 401/403/5xx, malformed JSON, empty text output |
| `503` | `SERVICE_MISCONFIGURED` | Missing `LLM_API_KEY` or unsupported `LLM_PROVIDER` |
| `504` | `PROVIDER_TIMEOUT` | Upstream connection/read timeout (`ConnectionException`) |
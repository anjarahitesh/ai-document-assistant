# Document Assistant: rules for this project

A public demo project. A visitor uploads a PDF, asks questions about it and gets answers with the page they come from.

## How it fits together

- `app/Documents/` turns a PDF into passages (`PdfReader`, `PassageSplitter`), finds them (`PassageSearch`) and remembers which ones the assistant has read (`ReadPassages`). `scripts/extract-text.mjs` does the reading with PDF.js.
- `app/Ai/` is the assistant: its instructions and its two tools, `SearchDocument` and `ReadPage`.
- `app/Actions/`, `app/Jobs/` and `app/Http/` connect this to the database, the queue and the API. `AnswerQuestion` yields the server-sent events `searching`, `delta`, `done` and `failed`; `AnswerEvent` in `resources/js/api/types.ts` is the other half.
- `app/Evaluation/` measures the answers. The questions are in `resources/evaluation/questions.json`.
- `resources/js/` is the React app. `api/` is the only place that talks to the server; `features/` holds the screens' parts.

## Rules

- A citation comes only from `ReadPassages::citedIn()`. Never trust a passage or page number that the model wrote.
- `[1]` and `[none]` are the only markers in an answer. A new one needs a change in the instructions, `DocumentAssistant::messages()`, `parseAnswer.ts` and `QuestionEvaluator`.
- After a change to the instructions, the tools, the splitter or the search, run `php artisan assistant:evaluate` and compare the result with the last commit. Do not write a rule for one failing question; find out why it failed.
- `resources/evaluation/results.json` comes only from the real model, never from the stand-in and never by hand.
- A document belongs to the workspace in the visitor's session. In any other workspace it must answer 404.
- Every route that costs money at the AI provider has a rate limit.
- Tests never call OpenAI: feature tests use the SDK's fakes, browser tests use `scripts/fake-ai.mjs`.
- Error messages are written for the person with the document, not for a developer. Details go to the log.
- Every screen has a loading, empty and error state, works with the keyboard and passes axe.
- Add no real documents or personal data. The sample company is invented, and its addresses end in `.example`.

## Checks before a change is finished

`composer check`, `npm run check` and `npm run test:e2e`. All must pass.

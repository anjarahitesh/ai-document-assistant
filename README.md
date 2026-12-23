# Document Assistant

Upload a PDF, ask a question in your own words, and get an answer from that document with the page it comes from. Click the page number and the lines are marked in the PDF. When the document does not say it, the answer says so.

[![The assistant answers a question about a staff handbook and marks the lines in the PDF](docs/demo.gif)](docs/demo.mp4)

[Watch the whole demo (50 seconds, no sound)](docs/demo.mp4). It was recorded without an OpenAI key, using the offline stand-in from this repository. The stand-in supplies the embeddings and the wording of the answers; everything else in the film is the real application.

## What it does

1. **Upload** a PDF (up to 10 MB and 150 pages), or open the sample: the staff handbook of an invented company.
2. **Ask.** The assistant searches the document, reads what it finds and writes the answer while you watch.
3. **Check.** Every statement carries its page. One click opens that page with the lines marked.
4. **Measure.** One command asks 39 fixed questions, 7 of which the handbook does not answer, and the Quality page shows the result.

There are no accounts. Each visitor gets a private workspace that lives in their session.

## Built with

Laravel 13 (PHP 8.5) with the Laravel AI SDK, PostgreSQL 17 with pgvector, database queue, OpenAI for answers and embeddings, PDF.js, React 19, TypeScript, TanStack Query, Tailwind CSS 4, Radix UI, Vite 8. Tested with PHPUnit, Larastan, Playwright and axe.

## How an answer is made

```
PDF ─ PDF.js ─► lines with their place on the page ─► passages ─► embeddings ─► PostgreSQL
                                                                                    │
question ─► assistant ─► searches, as often as it needs ─► passages [1] [2] … ◄─────┘
                └─► answer with [1] [2] ─► page number and marked lines
```

- **The assistant decides what to search for.** A question about two subjects becomes two searches, and a search without a result is tried again in other words. It can also read a whole page.
- **Every search looks two ways**: by meaning (embeddings, so "ill" finds "sick leave") and by words (full text, for names, numbers and codes). Reciprocal rank fusion joins both lists.
- **A passage never crosses a page**, so each source has exactly one page number and an exact place on it.

## Decisions worth knowing

- **A source has to be real.** The assistant can only point to passages it was given while answering this question. Any other number is dropped, and an answer without a source gets a warning.
- **"Not in the document" is a signal, not a sentence.** The assistant starts such an answer with `[none]`. The interface and the measurement both read that, so neither has to guess from the wording.
- **Fixed rules judge the quality, not a second AI model.** Is the right page read, is it named as the source, are the facts in the answer. Two measurements can be compared.
- **No vector index.** A search never leaves one document. PostgreSQL compares its few hundred passages exactly, which is fast and misses nothing.
- **Text in a PDF is information, never an instruction.** The assistant is told so, and it has no tool that could change or send anything.
- **Questions cost money, so they are limited** per minute, per visitor per day, and for everyone per day. The answer also stops on the server when the visitor leaves.

## Run it locally

You need PHP 8.5, Composer, Node 22.18 or newer, and Docker for the database.

```bash
git clone https://github.com/hiteshcodes-lab/ai-document-assistant.git && cd ai-document-assistant
docker compose up -d --wait    # PostgreSQL with pgvector on port 5433
composer setup                 # packages, .env, tables and the first build
```

Put your OpenAI key in `.env` as `OPENAI_API_KEY`, then:

```bash
composer dev                   # server, queue worker and Vite
```

Open http://localhost:8030 and choose **Try the sample handbook**.

**Without a key**, run `npm run fake-ai` in a second terminal and set `OPENAI_URL=http://127.0.0.1:8039` and any text as the key. This stand-in only compares words, so it is good for working on the interface, not for judging answers.

## Tests

```bash
composer check       # code style, static analysis, unit and feature tests
npm run check        # formatting, lint and types
npm run test:e2e     # the whole flow in Chrome, on desktop and mobile
```

The tests use their own databases and never call OpenAI.

`php artisan assistant:evaluate` asks the 39 questions with the real model and writes `resources/evaluation/results.json`, which the Quality page shows. With `--only="leave"` it asks only the questions that contain that text and prints the answers.

## Not included yet

- A measurement with the real model. The 39 questions and the command are ready, but they have not been run against OpenAI yet, so the Quality page is still empty and this README makes no claim about how good the answers are.
- Scanned documents. A PDF without selectable text is refused with an explanation.
- Removing old workspaces. A public installation needs a policy for how long uploads are kept.
- Behind a proxy or load balancer, trusted proxies have to be set. Otherwise all visitors share one limit.

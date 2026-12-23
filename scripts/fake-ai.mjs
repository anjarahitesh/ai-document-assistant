/**
 * A stand-in for the OpenAI API, for browser tests and for local work without a key. It understands
 * nothing: it compares words, and its answer is the sentence that shares the most words with the
 * question. Start it with `npm run fake-ai` and set OPENAI_URL=http://127.0.0.1:8039.
 */
import { createServer } from 'node:http';

const PORT = Number(process.env.FAKE_AI_PORT ?? 8039);
const DELAY_PER_WORD = Number(process.env.FAKE_AI_DELAY ?? 25);
const NOT_IN_DOCUMENT = '[none] The document does not say anything about this.';
/** A question with these words fails, to show what the app does when the AI service is down. */
const OUTAGE = 'simulate an outage';

const COMMON_WORDS = new Set(
    'a about after am an and any are as at be by can do does for from get give have how i in is it long many me much my not of on or per say the there this to was we what when which who will with work you your'.split(
        ' ',
    ),
);

createServer(async (request, response) => {
    const body = JSON.parse((await readAll(request)) || '{}');

    if (request.url === '/embeddings') {
        const inputs = [body.input].flat();

        return sendJson(response, {
            data: inputs.map((text, index) => ({ index, embedding: embed(text, body.dimensions) })),
            usage: { prompt_tokens: inputs.join(' ').length >> 2 },
        });
    }

    if (request.url === '/responses') {
        if (questionIn(body.input).includes(OUTAGE)) {
            return sendJson(response, { error: { message: 'Simulated outage.' } }, 500);
        }

        const item = nextItem(body.input);
        const finished = {
            id: 'resp_fake',
            model: body.model,
            status: 'completed',
            output: [item],
            usage: { input_tokens: JSON.stringify(body.input).length >> 2, output_tokens: 40 },
        };

        return body.stream ? stream(response, item, finished) : sendJson(response, finished);
    }

    return sendJson(response, { error: { message: `${request.url} is not part of the stand-in.` } }, 404);
}).listen(PORT, '127.0.0.1', () => console.log(`The AI stand-in listens on http://127.0.0.1:${PORT}`));

/** First a search with the question itself, then an answer from what the search found. */
function nextItem(input) {
    const question = questionIn(input);
    const foundPassages = input.at(-1)?.type === 'function_call_output' ? input.at(-1).output : null;

    if (foundPassages === null) {
        return {
            type: 'function_call',
            id: 'fc_fake',
            call_id: `call_${input.length}`,
            name: 'SearchDocument',
            arguments: JSON.stringify({ query: question }),
        };
    }

    return {
        type: 'message',
        id: 'msg_fake',
        role: 'assistant',
        content: [{ type: 'output_text', text: writeAnswer(question, foundPassages), annotations: [] }],
    };
}

function writeAnswer(question, foundPassages) {
    const wantedWords = new Set(wordsOf(question));
    let best = { score: 0 };

    for (const passage of foundPassages.split(/\n\n(?=\[\d+] Page )/)) {
        const [, number, text] = passage.match(/^\[(\d+)][^\n]*\n([\s\S]*)$/) ?? [];

        for (const sentence of (text ?? '').replace(/\s+/g, ' ').split(/(?<=[.?!])\s/)) {
            const score = new Set(wordsOf(sentence).filter((word) => wantedWords.has(word))).size;

            if (score > best.score) {
                best = { score, number, sentence };
            }
        }
    }

    // One shared word is chance; short questions have few words to share.
    return best.score >= Math.min(2, wantedWords.size) && best.score > 0
        ? `${best.sentence} [${best.number}]`
        : NOT_IN_DOCUMENT;
}

async function stream(response, item, finished) {
    const send = (event) => response.write(`data: ${JSON.stringify(event)}\n\n`);

    response.writeHead(200, { 'Content-Type': 'text/event-stream' });
    send({ type: 'response.created', response: { id: finished.id, model: finished.model } });

    if (item.type === 'function_call') {
        await pause(DELAY_PER_WORD * 10);
        send({ type: 'response.output_item.added', output_index: 0, item: { ...item, arguments: '' } });
        send({ type: 'response.function_call_arguments.done', item_id: item.id, arguments: item.arguments });
    } else {
        for (const word of item.content[0].text.split(/(?<=\s)/)) {
            await pause(DELAY_PER_WORD);
            send({ type: 'response.output_text.delta', item_id: item.id, delta: word });
        }

        send({ type: 'response.output_text.done', item_id: item.id });
    }

    send({ type: 'response.output_item.done', output_index: 0, item });
    send({ type: 'response.completed', response: finished });
    response.end();
}

/** Every word adds to one place in the vector, so texts with the same words point the same way. */
function embed(text, dimensions) {
    const vector = new Array(dimensions).fill(0);

    for (const word of wordsOf(text)) {
        let hash = 0;

        for (const character of word) {
            hash = (hash * 31 + character.charCodeAt(0)) >>> 0;
        }

        vector[hash % dimensions] += 1;
    }

    const length = Math.hypot(...vector);

    // A text of only common words still needs a direction.
    return length === 0 ? vector.fill(1, 0, 1) : vector.map((value) => value / length);
}

function wordsOf(text) {
    return (text.toLowerCase().match(/[\p{L}\d]+/gu) ?? [])
        .filter((word) => !COMMON_WORDS.has(word))
        .map((word) => word.replace(/(ing|ed|s)$/, ''));
}

function questionIn(input) {
    const message = input.findLast((item) => item.role === 'user');

    return typeof message?.content === 'string' ? message.content : (message?.content?.[0]?.text ?? '');
}

async function readAll(request) {
    const chunks = [];

    for await (const chunk of request) {
        chunks.push(chunk);
    }

    return Buffer.concat(chunks).toString();
}

function sendJson(response, body, status = 200) {
    response.writeHead(status, { 'Content-Type': 'application/json' });
    response.end(JSON.stringify(body));
}

function pause(milliseconds) {
    return new Promise((resolve) => setTimeout(resolve, milliseconds));
}

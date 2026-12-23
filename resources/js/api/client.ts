/** The server refused the request. The message is ready to show. */
export class ApiError extends Error {
    constructor(
        message: string,
        readonly status: number,
    ) {
        super(message);
    }
}

const UNREACHABLE = 'The server could not be reached. Check your connection and try again.';

const MESSAGE_BY_STATUS: Record<number, string> = {
    404: 'This document does not exist in your workspace.',
    413: 'The file is larger than 10 MB.',
    419: 'Your session has expired. Reload the page and try again.',
};

export async function request<Result>(method: string, path: string, body?: FormData | object): Promise<Result> {
    const response = await send(method, path, body);

    return (response.status === 204 ? undefined : await response.json()) as Result;
}

/** Sends a request whose answer arrives in pieces (server-sent events), and gives each piece as { name, data }. */
export async function* streamEvents<Event>(path: string, body: object, signal: AbortSignal): AsyncGenerator<Event> {
    const response = await send('POST', path, body, signal);
    const reader = response.body?.pipeThrough(new TextDecoderStream()).getReader();
    let buffer = '';

    while (reader) {
        const { value, done } = await reader.read().catch(() => {
            throw new ApiError(UNREACHABLE, 0);
        });

        if (done) {
            return;
        }

        const messages = (buffer + value).split('\n\n');
        // The last part may still be on its way.
        buffer = messages.pop() ?? '';

        for (const message of messages) {
            const [, name, data] = message.match(/^event: (\w+)\ndata: (.*)$/s) ?? [];

            if (name && data) {
                yield { name, data: JSON.parse(data) } as Event;
            }
        }
    }
}

async function send(method: string, path: string, body?: FormData | object, signal?: AbortSignal) {
    const isForm = body instanceof FormData;

    const response = await fetch(`/api/${path}`, {
        method,
        signal,
        headers: {
            Accept: 'application/json',
            'X-XSRF-TOKEN': readCookie('XSRF-TOKEN'),
            ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}),
        },
        body: isForm ? body : body && JSON.stringify(body),
    }).catch(() => {
        throw new ApiError(UNREACHABLE, 0);
    });

    if (!response.ok) {
        throw new ApiError(await readErrorMessage(response), response.status);
    }

    return response;
}

async function readErrorMessage(response: Response) {
    const knownMessage = MESSAGE_BY_STATUS[response.status];

    if (knownMessage) {
        return knownMessage;
    }

    if (response.status < 500) {
        const { message } = (await response.json().catch(() => ({}))) as { message?: string };

        if (message) {
            return message;
        }
    }

    return 'Something went wrong on the server. Try again.';
}

function readCookie(name: string) {
    const cookie = document.cookie.split('; ').find((entry) => entry.startsWith(`${name}=`));

    return cookie ? decodeURIComponent(cookie.slice(name.length + 1)) : '';
}

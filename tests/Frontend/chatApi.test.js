import assert from 'node:assert/strict';
import test from 'node:test';
import { chatSubmissionError, submitChatMessage } from '../../resources/js/Pages/Chat/chatApi.js';

const encoder = new TextEncoder();

function mockStream(chunks) {
    return {
        ok: true,
        body: new ReadableStream({
            start(controller) {
                for (const chunk of chunks) controller.enqueue(encoder.encode(chunk));
                controller.close();
            },
        }),
    };
}

test('chat stream delivers deltas and returns the persisted exchange', async () => {
    const originals = { fetch: globalThis.fetch, route: globalThis.route, document: globalThis.document };
    globalThis.route = () => '/chat/messages';
    globalThis.document = { querySelector: () => ({ getAttribute: () => 'csrf' }) };
    globalThis.fetch = async () => mockStream([
        'event: delta\ndata: {"text":"Hello "}\n\n',
        'event: delta\ndata: {"text":"there."}\n\n',
        'event: complete\ndata: {"messages":[{"id":1},{"id":2}]}\n\n',
    ]);

    try {
        const events = [];
        const messages = await submitChatMessage({ message: 'Hi', requestId: 'request-1' }, (event, text) => events.push([event, text]));
        assert.deepEqual(events, [['delta', 'Hello '], ['delta', 'there.']]);
        assert.deepEqual(messages, [{ id: 1 }, { id: 2 }]);
    } finally {
        globalThis.fetch = originals.fetch;
        globalThis.route = originals.route;
        globalThis.document = originals.document;
    }
});

test('chat stream resets provisional text after a retry', async () => {
    const originals = { fetch: globalThis.fetch, route: globalThis.route, document: globalThis.document };
    globalThis.route = () => '/chat/messages';
    globalThis.document = { querySelector: () => null };
    globalThis.fetch = async () => mockStream([
        'event: delta\ndata: {"text":"partial"}\n\n',
        'event: reset\ndata: {}\n\n',
        'event: delta\ndata: {"text":"complete"}\n\n',
        'event: complete\ndata: {"messages":[]}\n\n',
    ]);

    try {
        const events = [];
        await submitChatMessage({ message: 'Hi', requestId: 'request-2' }, (event, text) => events.push([event, text]));
        assert.deepEqual(events, [['delta', 'partial'], ['reset', ''], ['delta', 'complete']]);
    } finally {
        globalThis.fetch = originals.fetch;
        globalThis.route = originals.route;
        globalThis.document = originals.document;
    }
});

test('stream errors are surfaced through chat submission feedback', async () => {
    const originals = { fetch: globalThis.fetch, route: globalThis.route, document: globalThis.document };
    globalThis.route = () => '/chat/messages';
    globalThis.document = { querySelector: () => null };
    globalThis.fetch = async () => mockStream(['event: error\ndata: {"message":"Provider unavailable."}\n\n']);

    try {
        await assert.rejects(
            submitChatMessage({ message: 'Hi', requestId: 'request-3' }),
            (error) => chatSubmissionError(error) === 'Provider unavailable.',
        );
    } finally {
        globalThis.fetch = originals.fetch;
        globalThis.route = originals.route;
        globalThis.document = originals.document;
    }
});

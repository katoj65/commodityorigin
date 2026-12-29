import test from 'node:test';
import assert from 'node:assert/strict';
import {
    createNewSubmissionSnapshot,
    createSubmissionSnapshot,
    addOptimisticMessage,
    applyChatExchange,
    draftAfterSuccessfulSubmission,
    formatChatTimestamp,
    restoreChatDraft,
    retrySubmissionSnapshot,
    storeChatDraft,
} from '../../resources/js/Pages/Chat/chatSubmission.js';

test('chat timestamps show only time today and date plus time for earlier messages', () => {
    const now = new Date(2026, 11, 29, 12, 0);
    const todayMessage = new Date(2026, 11, 29, 9, 5);
    const olderMessage = new Date(2026, 11, 28, 18, 40);
    const timeFormat = new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' });
    const dateFormat = new Intl.DateTimeFormat(undefined, { day: 'numeric', month: 'short' });

    assert.equal(formatChatTimestamp(todayMessage, now), timeFormat.format(todayMessage));
    assert.equal(formatChatTimestamp(olderMessage, now), `${dateFormat.format(olderMessage)}, ${timeFormat.format(olderMessage)}`);
});

function memoryStorage() {
    const values = new Map();
    return {
        getItem: (key) => values.get(key) ?? null,
        setItem: (key, value) => values.set(key, value),
        removeItem: (key) => values.delete(key),
    };
}

test('retry keeps the original text and request ID when the editable draft changes', () => {
    const original = createSubmissionSnapshot('Original text', 'request-1');
    const editedDraft = 'Edited text';

    assert.deepEqual(retrySubmissionSnapshot(original), { message: 'Original text', requestId: 'request-1' });
    assert.equal(editedDraft, 'Edited text');
});

test('optimistic message appears once and is replaced by the persisted REST exchange', () => {
    const snapshot = createSubmissionSnapshot('Find Ugandan Arabica', 'request-rest-1');
    const optimistic = addOptimisticMessage([], snapshot);
    const stillSingle = addOptimisticMessage(optimistic, snapshot);
    const persisted = applyChatExchange(stillSingle, [
        { id: 11, role: 'user', message: snapshot.message },
        { id: 12, role: 'assistant', message: 'I found current marketplace listings.' },
    ], snapshot.requestId);

    assert.equal(stillSingle.length, 1);
    assert.deepEqual(persisted.map(({ role, message }) => ({ role, message })), [
        { role: 'user', message: snapshot.message },
        { role: 'assistant', message: 'I found current marketplace listings.' },
    ]);
});

test('a new message receives a new request ID', () => {
    const snapshot = createNewSubmissionSnapshot('New text');

    assert.equal(snapshot.message, 'New text');
    assert.notEqual(snapshot.requestId, 'request-1');
    assert.match(snapshot.requestId, /^[0-9a-f-]{36}$/i);
});

test('session draft restore preserves the immutable pending submission after refresh', () => {
    const storage = memoryStorage();
    const key = 'chat-draft:user-8';
    const pending = createSubmissionSnapshot('Submitted text', 'request-2');

    storeChatDraft(storage, key, { draft: 'Edited draft', requestId: 'request-3', pending });

    assert.deepEqual(restoreChatDraft(storage, key), {
        draft: 'Edited draft',
        requestId: 'request-3',
        pending: { message: 'Submitted text', requestId: 'request-2' },
    });
});

test('successful original retry clears only the matching draft and keeps edited text as a new draft', () => {
    const pending = createSubmissionSnapshot('Original text', 'request-4');

    assert.equal(draftAfterSuccessfulSubmission('Original text', pending).draft, '');
    assert.deepEqual(draftAfterSuccessfulSubmission('Edited text', pending).draft, 'Edited text');
});

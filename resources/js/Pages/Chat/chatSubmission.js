export function createRequestId() {
    return crypto.randomUUID();
}

export function createSubmissionSnapshot(message, requestId = createRequestId()) {
    return { message: message.trim(), requestId };
}

export function retrySubmissionSnapshot(snapshot) {
    return { message: snapshot.message, requestId: snapshot.requestId };
}

export function createNewSubmissionSnapshot(message) {
    return createSubmissionSnapshot(message, createRequestId());
}

export function formatChatTimestamp(value, now = new Date()) {
    if (!value) return '';

    const rawValue = value instanceof Date ? value : String(value);
    const normalizedValue = typeof rawValue === 'string' && /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/.test(rawValue)
        ? rawValue.replace(' ', 'T')
        : rawValue;
    const date = rawValue instanceof Date ? rawValue : new Date(normalizedValue);
    if (Number.isNaN(date.getTime())) return '';

    const time = new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' }).format(date);
    const isToday = date.getFullYear() === now.getFullYear()
        && date.getMonth() === now.getMonth()
        && date.getDate() === now.getDate();
    if (isToday) return time;

    const dateOptions = { day: 'numeric', month: 'short' };
    if (date.getFullYear() !== now.getFullYear()) dateOptions.year = 'numeric';
    const dateLabel = new Intl.DateTimeFormat(undefined, dateOptions).format(date);

    return `${dateLabel}, ${time}`;
}

export function draftAfterSuccessfulSubmission(currentDraft, snapshot) {
    return {
        draft: currentDraft.trim() === snapshot.message ? '' : currentDraft,
        requestId: createRequestId(),
    };
}

export function restoreChatDraft(storage, key) {
    try {
        const saved = JSON.parse(storage.getItem(key) ?? 'null');
        if (!saved || typeof saved.draft !== 'string' || typeof saved.requestId !== 'string') return null;

        const pending = typeof saved.pendingMessage === 'string' && typeof saved.pendingRequestId === 'string'
            ? { message: saved.pendingMessage, requestId: saved.pendingRequestId }
            : null;

        return { draft: saved.draft, requestId: saved.requestId, pending };
    } catch {
        return null;
    }
}

export function storeChatDraft(storage, key, { draft, requestId, pending }) {
    try {
        if (!draft && !pending) {
            storage.removeItem(key);
            return;
        }

        storage.setItem(key, JSON.stringify({
            draft,
            requestId,
            pendingMessage: pending?.message ?? null,
            pendingRequestId: pending?.requestId ?? null,
        }));
    } catch {
        // Keep the in-memory draft if browser session storage is unavailable.
    }
}

export function addOptimisticMessage(messages, snapshot) {
    if (messages.some((message) => message.request_id === snapshot.requestId && message.role === 'user')) return messages;

    return [...messages, {
        id: `pending:${snapshot.requestId}`,
        request_id: snapshot.requestId,
        role: 'user',
        message: snapshot.message,
        created_at: new Date().toISOString(),
        pending: true,
    }];
}

export function applyChatExchange(messages, exchange, requestId) {
    const ids = new Set(messages.filter((message) => !message.pending).map((message) => message.id));
    const retained = messages.filter((message) => !(message.pending && message.request_id === requestId));

    for (const message of exchange) {
        if (!ids.has(message.id)) retained.push(message);
    }

    return retained;
}

export function publishOptimisticMessage(snapshot) {
    window.dispatchEvent(new CustomEvent('bean-origin:chat-optimistic', { detail: { snapshot } }));
}

export function publishChatExchange(snapshot, messages) {
    window.dispatchEvent(new CustomEvent('bean-origin:chat-exchange', {
        detail: { requestId: snapshot.requestId, messages },
    }));
}

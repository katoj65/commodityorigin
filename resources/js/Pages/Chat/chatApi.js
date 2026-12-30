function dispatchEvent(block, onStreamEvent) {
    if (!block.trim()) return null;

    let event = 'message';
    const data = [];
    for (const line of block.replaceAll('\r', '').split('\n')) {
        if (line.startsWith('event:')) event = line.slice(6).trim();
        if (line.startsWith('data:')) data.push(line.slice(5).trimStart());
    }
    if (data.length === 0) return null;

    const payload = JSON.parse(data.join('\n'));
    if (event === 'delta' || event === 'reset') {
        onStreamEvent?.(event, payload.text ?? '');
    }
    if (event === 'error') {
        const error = new Error(payload.message || 'The AI assistant could not complete this request.');
        error.chatMessage = payload.message;
        throw error;
    }
    if (event === 'complete') return payload.messages;

    return null;
}

export async function submitChatMessage(snapshot, onStreamEvent = null) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const response = await fetch(route('chat.messages.store'), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json, text/event-stream',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
        },
        body: JSON.stringify({ message: snapshot.message, request_id: snapshot.requestId }),
    });

    if (!response.ok) {
        let data = {};
        try { data = await response.json(); } catch { /* A generic HTTP error is reported below. */ }
        const error = new Error(data.message || 'The AI assistant could not complete this request.');
        error.response = { data };
        throw error;
    }
    if (!response.body?.getReader) {
        throw new Error('Streaming is not available in this browser. Your message is still here; please retry.');
    }

    const reader = response.body.getReader();
    const decoder = new TextDecoder();
    let buffer = '';
    let messages = null;

    try {
        while (true) {
            const { value, done } = await reader.read();
            buffer += decoder.decode(value ?? new Uint8Array(), { stream: !done });
            buffer = buffer.replaceAll('\r\n', '\n');
            const blocks = buffer.split(/\n\n/);
            buffer = blocks.pop() ?? '';
            for (const block of blocks) {
                messages = dispatchEvent(block, onStreamEvent) ?? messages;
            }
            if (done) {
                if (buffer.trim()) messages = dispatchEvent(buffer, onStreamEvent) ?? messages;
                break;
            }
        }
    } finally {
        reader.releaseLock();
    }

    if (!Array.isArray(messages)) {
        throw new Error('The server ended the chat stream before saving a complete response. Your message is still here; please retry.');
    }

    return messages;
}

export function chatSubmissionError(error) {
    return error.response?.data?.errors?.message?.[0]
        ?? error.response?.data?.message
        ?? error.chatMessage
        ?? 'The AI assistant is temporarily unavailable. Your message is still here; please retry.';
}

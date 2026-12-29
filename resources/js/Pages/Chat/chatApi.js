import axios from 'axios';

export async function submitChatMessage(snapshot) {
    const response = await axios.post(route('chat.messages.store'), {
        message: snapshot.message,
        request_id: snapshot.requestId,
    }, {
        headers: { Accept: 'application/json' },
    });

    if (!Array.isArray(response.data?.messages)) {
        throw new Error('The server returned an invalid chat response. Your message is still here.');
    }

    return response.data.messages;
}

export function chatSubmissionError(error) {
    return error.response?.data?.errors?.message?.[0]
        ?? error.response?.data?.message
        ?? 'The AI assistant is temporarily unavailable. Your message is still here; please retry.';
}

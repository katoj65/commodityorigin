export const CHAT_NEAR_BOTTOM_THRESHOLD = 96;

export function isChatNearBottom(element, threshold = CHAT_NEAR_BOTTOM_THRESHOLD) {
    if (!element) return true;

    return element.scrollHeight - element.clientHeight - element.scrollTop <= threshold;
}

export function scrollChatElementToBottom(element, behavior = 'instant') {
    if (!element) return;
    const bottom = Math.max(0, element.scrollHeight - element.clientHeight);

    if (behavior === 'smooth' && typeof element.scrollTo === 'function') {
        element.scrollTo({ top: bottom, behavior: 'smooth' });
        return;
    }

    const previousScrollBehavior = element.style?.scrollBehavior;
    if (element.style) element.style.scrollBehavior = 'auto';
    element.scrollTop = bottom;
    if (element.style) element.style.scrollBehavior = previousScrollBehavior || '';
}

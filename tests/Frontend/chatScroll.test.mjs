import assert from 'node:assert/strict';
import test from 'node:test';
import { isChatNearBottom, scrollChatElementToBottom } from '../../resources/js/Pages/Chat/chatScroll.js';

test('detects a reader within the near-bottom threshold', () => {
    assert.equal(isChatNearBottom({ scrollHeight: 1000, clientHeight: 500, scrollTop: 420 }), true);
    assert.equal(isChatNearBottom({ scrollHeight: 1000, clientHeight: 500, scrollTop: 403 }), false);
});

test('positions initial history instantly without calling animated scroll', () => {
    let animatedScrollCalls = 0;
    const element = {
        scrollHeight: 1200,
        clientHeight: 600,
        scrollTop: 0,
        style: { scrollBehavior: 'smooth' },
        scrollTo() { animatedScrollCalls += 1; },
    };

    scrollChatElementToBottom(element);

    assert.equal(element.scrollTop, 600);
    assert.equal(element.style.scrollBehavior, 'smooth');
    assert.equal(animatedScrollCalls, 0);
});

test('follows new content smoothly when requested', () => {
    let scrollOptions;
    const element = {
        scrollHeight: 1200,
        clientHeight: 600,
        scrollTo(options) { scrollOptions = options; },
    };

    scrollChatElementToBottom(element, 'smooth');

    assert.deepEqual(scrollOptions, { top: 600, behavior: 'smooth' });
});

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import CoffeeDiscoveryResults from '@/Components/Chat/CoffeeDiscoveryResults.vue';
import { addOptimisticMessage, applyChatExchange, createNewSubmissionSnapshot, createRequestId, createSubmissionSnapshot, draftAfterSuccessfulSubmission, formatChatTimestamp, publishChatExchange, publishOptimisticMessage, restoreChatDraft, retrySubmissionSnapshot, storeChatDraft } from './chatSubmission.js';
import { chatSubmissionError, submitChatMessage } from './chatApi.js';
import { isChatNearBottom, scrollChatElementToBottom } from './chatScroll.js';
import {
    MagicStick, Paperclip, Memo, Microphone, Promotion, User,
} from '@element-plus/icons-vue';

const page = usePage();
const chatMessages = ref([...(page.props.chatMessages ?? [])]);
const chatSending = ref(false);
const streamedAssistantText = ref('');
watch(() => page.props.chatMessages, (messages) => {
    if (Array.isArray(messages)) chatMessages.value = [...messages];
});
const chatDraftStorageKey = `bean-origin:ai-chat-draft:${page.props.auth?.user?.id ?? 'guest'}`;

const restoredDraft = restoreChatDraft(sessionStorage, chatDraftStorageKey);
const chatForm = useForm({
    message: restoredDraft?.draft ?? '',
    request_id: restoredDraft?.requestId ?? createRequestId(),
});
const pendingSubmission = ref(restoredDraft?.pending ?? null);
const chatInput = ref(null);
const chatPageReady = ref(false);
const chatPanel = ref(null);
const chatStreamContent = ref(null);
let chatResizeObserver = null;
let followChatContentResize = true;
let forceFollowNextChatUpdate = false;

function askAboutListing(question) {
    chatForm.message = question;
    chatForm.clearErrors('message');
    nextTick(() => chatInput.value?.focus());
}

function dockChatAtBottom() {
    scrollChatElementToBottom(document.scrollingElement);
}

function onChatPageScroll() {
    if (chatPageReady.value) {
        followChatContentResize = isChatNearBottom(document.scrollingElement);
    }
}

function onChatPanelResize() {
    if (chatPageReady.value && followChatContentResize) {
        dockChatAtBottom();
    }
}

watch(chatStreamContent, (content, previousContent) => {
    if (previousContent) chatResizeObserver?.unobserve(previousContent);
    if (content) chatResizeObserver?.observe(content);
});

function persistChatDraft() {
    storeChatDraft(sessionStorage, chatDraftStorageKey, {
        draft: chatForm.message,
        requestId: chatForm.request_id,
        pending: pendingSubmission.value,
    });
}

watch(() => [chatForm.message, chatForm.request_id, pendingSubmission.value?.message, pendingSubmission.value?.requestId], persistChatDraft, { flush: 'sync' });
watch(() => chatForm.message, (draft) => {
    if (pendingSubmission.value && draft.trim() !== pendingSubmission.value.message && chatForm.request_id === pendingSubmission.value.requestId) {
        chatForm.request_id = createRequestId();
    }
});

async function sendSnapshot(snapshot) {
    if (chatSending.value) return;
    chatForm.clearErrors();
    pendingSubmission.value = snapshot;
    chatSending.value = true;
    streamedAssistantText.value = '';
    chatForm.message = '';
    const nextMessages = addOptimisticMessage(chatMessages.value, snapshot);
    if (nextMessages === chatMessages.value) {
        nextTick(dockChatAtBottom);
    } else {
        forceFollowNextChatUpdate = true;
        chatMessages.value = nextMessages;
    }
    publishOptimisticMessage(snapshot);
    try {
        const exchange = await submitChatMessage(snapshot, (event, text) => {
            streamedAssistantText.value = event === 'reset' ? '' : streamedAssistantText.value + text;
        });
        chatMessages.value = applyChatExchange(chatMessages.value, exchange, snapshot.requestId);
        streamedAssistantText.value = '';
        publishChatExchange(snapshot, exchange);
        const nextDraft = draftAfterSuccessfulSubmission(chatForm.message, snapshot);
        pendingSubmission.value = null;
        chatForm.message = nextDraft.draft;
        chatForm.request_id = nextDraft.requestId;
        chatForm.clearErrors();
    } catch (error) {
        streamedAssistantText.value = '';
        chatForm.setError('message', chatSubmissionError(error));
    } finally {
        chatSending.value = false;
    }
}

function submitMessage() {
    if (pendingSubmission.value) {
        sendSnapshot(pendingSubmission.value);
        return;
    }

    const message = chatForm.message.trim();
    chatForm.clearErrors();
    if (!message) {
        chatForm.setError('message', 'Enter a message before sending.');
        return;
    }
    if (message.length > 2000) {
        chatForm.setError('message', 'Messages must be 2,000 characters or fewer.');
        return;
    }

    sendSnapshot(createSubmissionSnapshot(message, chatForm.request_id));
}

function sendEditedDraftAsNew() {
    const message = chatForm.message.trim();
    if (!message || message.length > 2000) return;
    const snapshot = createNewSubmissionSnapshot(message);
    chatForm.request_id = snapshot.requestId;
    sendSnapshot(snapshot);
}

function retryOriginalSubmission() {
    if (pendingSubmission.value) sendSnapshot(retrySubmissionSnapshot(pendingSubmission.value));
}

watch(chatMessages, () => {
    const forceFollow = forceFollowNextChatUpdate;
    const shouldFollow = forceFollow || isChatNearBottom(document.scrollingElement);
    forceFollowNextChatUpdate = false;
    followChatContentResize = shouldFollow;
    if (!shouldFollow) return;

    nextTick(() => {
        if (forceFollow && followChatContentResize) {
            dockChatAtBottom();
        } else if (followChatContentResize && isChatNearBottom(document.scrollingElement)) {
            window.requestAnimationFrame(() => {
                if (followChatContentResize) {
                    scrollChatElementToBottom(document.scrollingElement, 'smooth');
                }
            });
        }
    });
}, { flush: 'pre' });

function onOptimisticMessage(event) {
    chatMessages.value = addOptimisticMessage(chatMessages.value, event.detail.snapshot);
}

function onChatExchange(event) {
    chatMessages.value = applyChatExchange(chatMessages.value, event.detail.messages, event.detail.requestId);
}

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onChatPageScroll);
    chatResizeObserver?.disconnect();
    window.removeEventListener('bean-origin:chat-optimistic', onOptimisticMessage);
    window.removeEventListener('bean-origin:chat-exchange', onChatExchange);
});

onMounted(() => {
    window.addEventListener('bean-origin:chat-optimistic', onOptimisticMessage);
    window.addEventListener('bean-origin:chat-exchange', onChatExchange);
    window.addEventListener('scroll', onChatPageScroll, { passive: true });

    if (typeof ResizeObserver !== 'undefined' && chatPanel.value) {
        chatResizeObserver = new ResizeObserver(onChatPanelResize);
        chatResizeObserver.observe(chatPanel.value);
        if (chatStreamContent.value) chatResizeObserver.observe(chatStreamContent.value);
    }

    nextTick(() => {
        dockChatAtBottom();
        window.requestAnimationFrame(() => {
            dockChatAtBottom();
            followChatContentResize = true;
            chatPageReady.value = true;
        });
    });
});
</script>

<template>
    <MainLayout title="AI Assistant">
        <div class="chat-page" :class="{ 'chat-page--positioning': !chatPageReady }">
            <header class="chat-page-header">
                <div class="chat-page-header__title-group">
                    <nav class="chat-page-header__breadcrumb" aria-label="Breadcrumb">
                        <span>AI Agents</span>
                        <span aria-hidden="true">›</span>
                        <strong>Sourcing Assistant</strong>
                    </nav>
                    <h1>AI Coffee Sourcing Chat</h1>
                </div>
            </header>
            <div class="chat-workspace">
                <!-- CENTER PANEL: chat workspace -->
                <main ref="chatPanel" class="chat-panel-col chat-panel-col--center">
                    <div v-if="chatMessages.length === 0" ref="chatStreamContent" class="chat-stream chat-stream--empty" aria-live="polite">
                        <div class="chat-empty-state">
                            <div class="chat-avatar chat-avatar--ai"><el-icon :size="20"><MagicStick /></el-icon></div>
                            <h2>Start a conversation</h2>
                            <p>Your messages and the assistant’s replies will appear here.</p>
                        </div>
                    </div>
                    <div v-else ref="chatStreamContent" class="chat-stream chat-stream--live" aria-live="polite">
                        <div
                            v-for="message in chatMessages"
                            :key="message.id"
                            class="chat-row"
                            :class="message.role === 'user' ? 'chat-row--user' : 'chat-row--ai'"
                        >
                            <template v-if="message.role === 'user'">
                                <div class="chat-bubble chat-bubble--user">
                                    <p>{{ message.message }}</p>
                                    <small v-if="message.pending" class="chat-message-pending">Sending…</small>
                                    <time v-if="formatChatTimestamp(message.created_at)" class="chat-bubble__meta" :datetime="message.created_at?.replace(' ', 'T')">{{ formatChatTimestamp(message.created_at) }}</time>
                                </div>
                                <div class="chat-avatar chat-avatar--user"><el-icon :size="15"><User /></el-icon></div>
                            </template>
                            <template v-else>
                                <div class="chat-avatar chat-avatar--ai"><el-icon :size="17"><MagicStick /></el-icon></div>
                                <div class="chat-turn">
                                    <p class="chat-narrative">{{ message.message }}</p>
                                    <time v-if="formatChatTimestamp(message.created_at)" class="chat-message-time" :datetime="message.created_at?.replace(' ', 'T')">{{ formatChatTimestamp(message.created_at) }}</time>
                                    <CoffeeDiscoveryResults
                                        v-if="message.discovery_data"
                                        :snapshot="message.discovery_data"
                                        :assessment="message.message"
                                        @ask-question="askAboutListing"
                                    />
                                </div>
                            </template>
                        </div>
                        <div v-if="chatSending" class="chat-row chat-row--ai" role="status" aria-live="polite" aria-label="Bean Origin AI is preparing a response">
                            <div class="chat-avatar chat-avatar--ai"><el-icon :size="17"><MagicStick /></el-icon></div>
                            <div class="chat-working">
                                <template v-if="streamedAssistantText">{{ streamedAssistantText }}</template>
                                <template v-else><span class="chat-working__dots"><i></i><i></i><i></i></span> Bean Origin AI is preparing a response…</template>
                            </div>
                        </div>
                    </div>

                </main>

            </div>

            <div class="chat-composer">
                <div class="chat-composer__grid">
                    <div class="chat-composer__slot">
                        <form class="chat-input-wrap" @submit.prevent="submitMessage">
                            <div class="chat-input-wrap__left">
                                <button type="button" class="chat-icon-btn" title="Attach Document"><el-icon :size="16"><Paperclip /></el-icon></button>
                                <button type="button" class="chat-icon-btn" title="Attach Reference Lot / Contract"><el-icon :size="16"><Memo /></el-icon></button>
                            </div>
                            <input
                                ref="chatInput"
                                v-model="chatForm.message"
                                type="text"
                                class="chat-input"
                                maxlength="2000"
                                placeholder="Ask about coffee, orders, or trade workflows..."
                                aria-label="Message the Bean Origin AI assistant"
                                :aria-invalid="Boolean(chatForm.errors.message)"
                                :disabled="chatSending"
                                @input="chatForm.clearErrors('message')"
                            />
                            <div class="chat-input-wrap__right">
                                <button type="button" class="chat-icon-btn" title="Voice Input"><el-icon :size="16"><Microphone /></el-icon></button>
                                <button
                                    type="submit"
                                    class="chat-send-btn"
                                    aria-label="Send message"
                                    :disabled="chatSending || !chatForm.message.trim()"
                                    :title="chatSending ? 'Sending message' : 'Send message'"
                                >
                                    <el-icon :size="15"><Promotion /></el-icon>
                                </button>
                            </div>
                        </form>
                        <div v-if="!chatSending && (chatForm.errors.message || pendingSubmission)" class="chat-input-error-row" role="status">
                            <p class="chat-input-error">{{ chatForm.errors.message || 'A previous submission may have completed. Retry the original message or send changes as a new message.' }}</p>
                            <button v-if="pendingSubmission" type="button" class="chat-retry-btn" :disabled="chatSending" @click="retryOriginalSubmission">Retry original</button>
                            <button v-if="pendingSubmission && chatForm.message.trim() && chatForm.message.trim() !== pendingSubmission.message" type="button" class="chat-retry-btn" :disabled="chatSending" @click="sendEditedDraftAsNew">Send edited as new</button>
                        </div>
                        <div class="chat-composer__footer">
                            <span>Powered by Bean Origin Sovereign Multi-Agent Protocol · ICE Futures linked</span>
                            <span>Press <kbd>Return ↵</kbd> to send</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </MainLayout>
</template>

<style scoped>
.chat-page { display: flex; flex-direction: column; gap: 16px; padding-bottom: 100px; }
.chat-page--positioning { visibility: hidden; }
.chat-page-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.chat-page-header__title-group { display: flex; flex-direction: column; gap: 4px; }
.chat-page-header__breadcrumb { display: flex; align-items: center; gap: 6px; color: var(--dp-on-surface-variant); font-size: 12px; font-weight: 500; }
.chat-page-header__breadcrumb strong { color: var(--dp-primary); font-weight: 700; }
.chat-page-header h1 { margin: 0; color: var(--dp-on-surface); font-size: clamp(1.35rem, 2vw, 1.75rem); font-weight: 800; letter-spacing: -0.02em; line-height: 1.2; }
.chat-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: var(--dp-on-surface-variant); }
.chat-mono { font-family: var(--dp-font-mono); }

@keyframes chat-pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.35; } }

.chat-tag { display: inline-flex; align-items: center; gap: 4px; padding: 2px 9px; border-radius: 5px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; }
.chat-tag--sm { padding: 1px 7px; font-size: 9px; }
.chat-tag--emphasis { background: var(--dp-primary-container); color: var(--dp-on-primary-container); }
.chat-tag--positive { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }
.chat-tag--neutral { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }

/* Workspace grid */
.chat-workspace { display: grid; grid-template-columns: minmax(0, calc(100% - 226px)); gap: 16px; align-items: stretch; }
.chat-panel-col { background: var(--dp-surface-container-lowest); border-radius: 12px; }

/* Center panel */
.chat-panel-col--center { display: flex; flex-direction: column; min-height: calc(100vh - 240px); overflow: visible; }

.chat-stream { padding: 4px 20px 20px; display: flex; flex-direction: column; gap: 22px; }
.chat-stream--live { flex: 1; min-height: 320px; max-height: none; overflow: visible; }
.chat-stream--empty { flex: 1; min-height: 260px; align-items: center; justify-content: center; }
.chat-empty-state { display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 28px 20px; text-align: center; }
.chat-empty-state h2 { margin: 0; color: var(--dp-on-surface); font-size: 16px; font-weight: 700; }
.chat-empty-state p, .chat-context-empty p { margin: 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.chat-row { display: flex; gap: 14px; width: 100%; }
.chat-row--user { justify-content: flex-end; }
.chat-row--ai { justify-content: flex-start; align-items: flex-start; }
.chat-avatar { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; }
.chat-avatar--user { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }
.chat-avatar--ai { width: 32px; height: 32px; border-radius: 9px; background: var(--dp-primary); color: var(--dp-on-primary); }

.chat-bubble { max-width: min(704px, 82%); }
.chat-bubble--user { background: var(--dp-surface-container-low); color: var(--dp-on-surface); border-radius: 16px 16px 4px 16px; padding: 14px 18px; }
.chat-bubble--user p { margin: 0; font-size: var(--dp-content-font-size); line-height: 1.55; font-weight: 500; }
.chat-bubble__meta { display: flex; align-items: center; justify-content: flex-end; gap: 6px; margin-top: 6px; font-size: 10px; font-family: var(--dp-font-mono); opacity: 0.75; }

.chat-turn { flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: flex-start; gap: 10px; }
.chat-reasoning-pill { display: inline-flex; align-items: center; gap: 8px; padding: 7px 12px; border-radius: 999px; background: var(--dp-surface-container-low); font-size: 11px; font-weight: 500; color: var(--dp-on-surface-variant); width: fit-content; }
.chat-narrative { margin: 0; font-size: var(--dp-content-font-size); line-height: 1.6; color: var(--dp-on-surface); }
.chat-message-time { align-self: flex-end; margin-top: -9px; color: var(--dp-on-surface-variant); font-size: 10px; line-height: 1.2; }
.chat-narrative strong { color: var(--dp-primary); }
.chat-working { display: flex; align-items: center; gap: 9px; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.chat-working__dots, .ai-chat-working__dots { display: inline-flex; align-items: center; gap: 4px; }
.chat-working__dots i, .ai-chat-working__dots i { width: 6px; height: 6px; border-radius: 50%; background: var(--dp-primary); animation: chat-working-pulse 1s ease-in-out infinite; }
.chat-working__dots i:nth-child(2), .ai-chat-working__dots i:nth-child(2) { animation-delay: 0.15s; }
.chat-working__dots i:nth-child(3), .ai-chat-working__dots i:nth-child(3) { animation-delay: 0.3s; }
@keyframes chat-working-pulse { 0%, 60%, 100% { opacity: 0.35; transform: translateY(0); } 30% { opacity: 1; transform: translateY(-3px); } }

.chat-lot-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.chat-lot-card { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; padding: 14px; display: flex; flex-direction: column; gap: 10px; }
.chat-lot-card__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
.chat-lot-card__badges { display: flex; align-items: center; gap: 6px; margin-bottom: 5px; }
.chat-lot-card__id { font-size: 10px; color: var(--dp-on-surface-variant); }
.chat-lot-card__title { margin: 0; font-size: 12px; font-weight: 800; color: var(--dp-on-surface); line-height: 1.3; }
.chat-lot-card__price { text-align: right; }
.chat-lot-card__price span { font-size: 14px; font-weight: 800; color: var(--dp-primary); }
.chat-lot-card__price small { font-size: 10px; font-weight: 500; color: var(--dp-on-surface-variant); }
.chat-lot-card__price p { margin: 1px 0 0; font-size: 9px; text-transform: uppercase; font-weight: 700; color: var(--dp-on-surface-variant); }
.chat-lot-card__price--muted span { color: var(--dp-on-surface); }
.chat-lot-card__detail { display: flex; align-items: center; gap: 10px; background: var(--dp-surface-container-low); padding: 8px; border-radius: 8px; }
.chat-lot-thumb { width: 44px; height: 44px; border-radius: 8px; background: var(--dp-surface-container-high); color: var(--dp-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.chat-lot-card__detail-text { display: flex; flex-direction: column; font-size: 11px; line-height: 1.35; }
.chat-lot-card__spec { font-weight: 700; color: var(--dp-on-surface); font-size: var(--dp-content-font-size); }
.chat-lot-card__coop { color: var(--dp-on-surface-variant); font-size: 10px; }
.chat-lot-card__stats { display: flex; align-items: center; gap: 6px; margin-top: 3px; font-size: 10px; color: var(--dp-on-surface-variant); }
.chat-lot-card__score { color: var(--dp-primary); font-weight: 700; }
.chat-lot-card__seller { display: flex; align-items: center; justify-content: space-between; font-size: var(--dp-content-font-size); color: var(--dp-on-surface-variant); font-weight: 600; }
.chat-lot-card__trust { display: flex; align-items: center; gap: 3px; font-size: 10px; font-weight: 700; color: var(--dp-primary); }
.chat-lot-card__trust--muted { color: var(--dp-on-surface-variant); }
.chat-lot-card__actions { display: flex; align-items: center; gap: 6px; }

.chat-btn-primary { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 7px 10px; border-radius: 8px; border: none; background: var(--dp-primary); color: var(--dp-on-primary); font-size: 11px; font-weight: 700; cursor: pointer; }
.chat-btn-primary:hover { opacity: 0.9; }
.chat-btn-plain { flex: 1; padding: 7px 10px; border-radius: 8px; border: none; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 11px; font-weight: 700; cursor: pointer; }
.chat-btn-plain:hover { background: var(--dp-surface-container-high); }
.chat-btn-text { padding: 7px 10px; border-radius: 8px; border: none; background: transparent; color: var(--dp-on-surface-variant); font-size: 11.5px; font-weight: 600; cursor: pointer; }
.chat-btn-text:hover { color: var(--dp-on-surface); }
.chat-btn-danger { margin-left: auto; padding: 7px 10px; border-radius: 8px; border: none; background: transparent; color: var(--dp-error); font-size: 11.5px; font-weight: 600; cursor: pointer; }
.chat-btn-danger:hover { text-decoration: underline; }

.chat-table-wrap { background: var(--dp-surface-container-lowest); border: 1px solid var(--dp-outline-variant); border-radius: 12px; overflow: hidden; }
.chat-table { width: 100%; border-collapse: collapse; font-size: 11px; }
.chat-table thead { background: var(--dp-surface-container-low); }
.chat-table th { text-align: left; padding: 9px 12px; font-size: 11px; font-weight: 700; color: var(--dp-on-surface); }
.chat-table__selected-head { color: var(--dp-primary); }
.chat-table td { padding: 8px 12px; color: var(--dp-on-surface-variant); font-weight: 500; font-size: var(--dp-content-font-size); }
.chat-table td:first-child { color: var(--dp-on-surface-variant); }
.chat-table td:nth-child(2) { color: var(--dp-on-surface); font-weight: 600; }
.chat-table__accent { color: var(--dp-primary) !important; font-weight: 700 !important; display: flex; align-items: center; gap: 4px; }
.chat-table__accent--bold { font-weight: 800 !important; }
.chat-table tbody tr:nth-child(even) { background: var(--dp-surface-container-low); }

.chat-po-card { background: var(--dp-surface-container-low); border-radius: 12px; padding: 16px; display: flex; flex-direction: column; gap: 12px; }
.chat-po-card__head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.chat-po-card__title { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 800; color: var(--dp-on-surface); }
.chat-po-breakdown { background: var(--dp-surface-container-lowest); padding: 13px; border-radius: 10px; display: flex; flex-direction: column; gap: 7px; }
.chat-po-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: var(--dp-content-font-size); }
.chat-po-row span:first-child { color: var(--dp-on-surface-variant); }
.chat-po-row strong { color: var(--dp-on-surface); font-weight: 700; }
.chat-po-row__price { display: flex; align-items: center; gap: 7px; }
.chat-po-row__strike { font-size: 11px; text-decoration: line-through; color: var(--dp-on-surface-variant); }
.chat-po-row__price strong { color: var(--dp-primary); font-size: var(--dp-content-font-size); }
.chat-po-row--total { padding-top: 8px; margin-top: 2px; border-top: 1px solid var(--dp-outline-variant); }
.chat-po-row--total strong { font-size: 14px; color: var(--dp-primary); font-weight: 800; }
.chat-po-row--footnote { font-size: 10.5px; }
.chat-po-row--footnote strong { font-weight: 600; }
.chat-po-card__buttons { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.chat-po-card__buttons .chat-btn-primary, .chat-po-card__buttons .chat-btn-plain { flex: none; }

.chat-sources { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; font-size: 10.5px; color: var(--dp-on-surface-variant); }
.chat-source-link { display: inline-flex; align-items: center; gap: 4px; color: var(--dp-on-surface-variant); cursor: pointer; text-decoration: underline; }
.chat-source-link:hover { color: var(--dp-primary); }

.chat-workflow-status { display: flex; align-items: center; gap: 8px; padding: 9px 12px; border-radius: 8px; background: var(--dp-surface-container-low); font-size: var(--dp-content-font-size); color: var(--dp-on-surface-variant); }
.chat-workflow-status__pulse { width: 7px; height: 7px; border-radius: 50%; background: var(--dp-primary); animation: chat-pulse 1.6s ease-in-out infinite; flex-shrink: 0; }
.chat-workflow-status__step { font-weight: 700; color: var(--dp-on-surface); }

/* Composer — a true fixed footer spanning the full page edge-to-edge (past
   the app sidebar); its inner content is constrained to the same grid
   tracks as .chat-workspace so it lines up with the center column only. */
.chat-composer {
    position: fixed;
    left: 288px;
    right: 0;
    bottom: 0;
    z-index: 30;
    background: var(--dp-surface-container-lowest);
}
.chat-composer__grid { display: grid; grid-template-columns: 1fr 210px; gap: 16px; padding: 12px 64px 14px; }
.chat-composer__slot { grid-column: 1; display: flex; flex-direction: column; gap: 6px; min-width: 0; }
.chat-input-wrap { display: flex; align-items: center; gap: 4px; background: var(--dp-surface-container-low); border-radius: 12px; padding: 6px; }
.chat-input-wrap:focus-within { background: var(--dp-surface-container-high); }
.chat-input-wrap__left, .chat-input-wrap__right { display: flex; align-items: center; gap: 2px; }
.chat-icon-btn { width: 30px; height: 30px; border-radius: 8px; border: none; background: transparent; color: var(--dp-on-surface-variant); display: flex; align-items: center; justify-content: center; cursor: pointer; }
.chat-icon-btn:hover { background: var(--dp-surface-container-high); color: var(--dp-on-surface); }
.chat-input { flex: 1; min-width: 0; background: transparent; border: none !important; padding: 0 8px; font-size: var(--dp-content-font-size); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.chat-input:focus, .chat-input:focus-visible { outline: none !important; box-shadow: none !important; border: none !important; }
.chat-send-btn { width: 34px; height: 34px; border-radius: 9px; border: none; background: var(--dp-primary); color: var(--dp-on-primary); display: flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; }
.chat-send-btn:hover { opacity: 0.9; }
.chat-send-btn:disabled { cursor: not-allowed; opacity: 0.55; }
.chat-input-error { margin: 0 0 0 38px; color: var(--dp-error); font-size: 11px; line-height: 1.4; }
.chat-input-error-row { display: flex; align-items: center; gap: 10px; margin-left: 38px; }
.chat-input-error-row .chat-input-error { margin-left: 0; }
.chat-retry-btn { border: 0; padding: 2px 7px; background: transparent; color: var(--dp-primary); font: inherit; font-weight: 600; cursor: pointer; }
.chat-retry-btn:disabled { opacity: .55; cursor: not-allowed; }
.chat-composer__footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 10px; color: var(--dp-on-surface-variant); flex-wrap: wrap; }
.chat-composer__footer kbd { padding: 1px 5px; background: var(--dp-surface-container); border-radius: 4px; font-family: var(--dp-font-mono); font-size: 9px; }

.chat-messages-end { min-height: 1px; scroll-margin-bottom: 150px; }

@media (max-width: 1279.98px) {
    .chat-composer { left: 0; }
    .chat-composer__grid { padding-left: 24px; padding-right: 24px; }
}
@media (max-width: 1024px) {
    .chat-workspace { grid-template-columns: minmax(0, 1fr); }
    .chat-panel-col--center { min-height: calc(100vh - 300px); }
    .chat-composer__grid { grid-template-columns: 1fr; }
    .chat-composer__slot { grid-column: 1; }
}
@media (max-width: 767.98px) {
    .chat-composer__grid { padding-left: 16px; padding-right: 16px; }
    .chat-stream { padding: 4px 14px 16px; gap: 18px; }
    .chat-bubble { max-width: 90%; }
}
@media (max-width: 479.98px) {
    .chat-composer__grid { padding-left: 12px; padding-right: 12px; }
    .chat-stream { padding-right: 10px; padding-left: 10px; }
}
</style>

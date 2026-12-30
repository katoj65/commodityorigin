<script setup>
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import CoffeeDiscoveryResults from '@/Components/Chat/CoffeeDiscoveryResults.vue';
import { addOptimisticMessage, applyChatExchange, createNewSubmissionSnapshot, createRequestId, createSubmissionSnapshot, draftAfterSuccessfulSubmission, formatChatTimestamp, publishChatExchange, publishOptimisticMessage, restoreChatDraft, retrySubmissionSnapshot, storeChatDraft } from '@/Pages/Chat/chatSubmission.js';
import { chatSubmissionError, submitChatMessage } from '@/Pages/Chat/chatApi.js';
import { isChatNearBottom, scrollChatElementToBottom } from '@/Pages/Chat/chatScroll.js';
import { ChatDotRound, Promotion, FullScreen, Edit, Delete, Check, Close } from '@element-plus/icons-vue';

const page = usePage();
const aiChatMessages = ref([...(page.props.chatMessages ?? [])]);
watch(() => page.props.chatMessages, (messages) => {
    if (Array.isArray(messages)) aiChatMessages.value = [...messages];
});

const AI_CHAT_OPEN_STORAGE_KEY = 'aiChatOpen';

const aiChatOpen = ref(localStorage.getItem(AI_CHAT_OPEN_STORAGE_KEY) === 'true');
const aiChatDraftStorageKey = `bean-origin:ai-chat-widget-draft:${page.props.auth?.user?.id ?? 'guest'}`;
const restoredAiChatDraft = restoreChatDraft(sessionStorage, aiChatDraftStorageKey);
const aiChatInput = ref(restoredAiChatDraft?.draft ?? '');
const aiChatSending = ref(false);
const streamedAssistantText = ref('');
const aiChatRequestId = ref(restoredAiChatDraft?.requestId ?? createRequestId());
const aiChatPendingSubmission = ref(restoredAiChatDraft?.pending ?? null);
const aiChatError = ref('');
const aiChatMessagesContainer = ref(null);
const aiChatMessageContent = ref(null);
const aiChatPositioned = ref(false);
let aiChatResizeObserver = null;
let followAiChatContentResize = true;
let forceFollowNextAiChatUpdate = false;

function persistAiChatDraft() {
    storeChatDraft(sessionStorage, aiChatDraftStorageKey, {
        draft: aiChatInput.value,
        requestId: aiChatRequestId.value,
        pending: aiChatPendingSubmission.value,
    });
}

watch(() => [aiChatInput.value, aiChatRequestId.value, aiChatPendingSubmission.value?.message, aiChatPendingSubmission.value?.requestId], persistAiChatDraft, { flush: 'sync' });
watch(aiChatInput, (draft) => {
    if (aiChatPendingSubmission.value && draft.trim() !== aiChatPendingSubmission.value.message && aiChatRequestId.value === aiChatPendingSubmission.value.requestId) {
        aiChatRequestId.value = createRequestId();
    }
});

watch(aiChatOpen, (isOpen) => {
    localStorage.setItem(AI_CHAT_OPEN_STORAGE_KEY, isOpen ? 'true' : 'false');
});

function positionAiChatBeforeReveal() {
    aiChatPositioned.value = false;
    nextTick(() => {
        scrollChatElementToBottom(aiChatMessagesContainer.value);
        window.requestAnimationFrame(() => {
            scrollChatElementToBottom(aiChatMessagesContainer.value);
            followAiChatContentResize = true;
            aiChatPositioned.value = true;
        });
    });
}

function openAiChat() {
    aiChatOpen.value = true;
    positionAiChatBeforeReveal();
}

function onAiChatScroll() {
    followAiChatContentResize = isChatNearBottom(aiChatMessagesContainer.value);
}

function onAiChatContentResize() {
    if (aiChatPositioned.value && followAiChatContentResize) {
        scrollChatElementToBottom(aiChatMessagesContainer.value);
    }
}

watch(aiChatMessageContent, (content, previousContent) => {
    if (previousContent) aiChatResizeObserver?.unobserve(previousContent);
    if (content) aiChatResizeObserver?.observe(content);
});

async function sendAiChatMessage(asNew = false) {
    if (aiChatSending.value) return;

    const text = asNew || !aiChatPendingSubmission.value
        ? aiChatInput.value.trim()
        : aiChatPendingSubmission.value.message;
    if (!text || text.length > 2000) return;

    aiChatError.value = '';
    aiChatSending.value = true;
    streamedAssistantText.value = '';
    const snapshot = asNew
        ? createNewSubmissionSnapshot(text)
        : (!aiChatPendingSubmission.value
            ? createSubmissionSnapshot(text, aiChatRequestId.value)
            : retrySubmissionSnapshot(aiChatPendingSubmission.value));
    aiChatRequestId.value = snapshot.requestId;
    aiChatPendingSubmission.value = snapshot;
    aiChatInput.value = '';

    const nextMessages = addOptimisticMessage(aiChatMessages.value, snapshot);
    if (nextMessages === aiChatMessages.value) {
        nextTick(() => scrollChatElementToBottom(aiChatMessagesContainer.value));
    } else {
        forceFollowNextAiChatUpdate = true;
        aiChatMessages.value = nextMessages;
    }
    publishOptimisticMessage(snapshot);
    try {
        const exchange = await submitChatMessage(snapshot, (event, textChunk) => {
            streamedAssistantText.value = event === 'reset' ? '' : streamedAssistantText.value + textChunk;
        });
        aiChatMessages.value = applyChatExchange(aiChatMessages.value, exchange, snapshot.requestId);
        streamedAssistantText.value = '';
        publishChatExchange(snapshot, exchange);
        const nextDraft = draftAfterSuccessfulSubmission(aiChatInput.value, snapshot);
        aiChatPendingSubmission.value = null;
        aiChatInput.value = nextDraft.draft;
        aiChatRequestId.value = nextDraft.requestId;
        aiChatError.value = '';
    } catch (error) {
        streamedAssistantText.value = '';
        aiChatError.value = chatSubmissionError(error);
    } finally {
        aiChatSending.value = false;
    }
}

watch(aiChatMessages, () => {
    const forceFollow = forceFollowNextAiChatUpdate;
    const shouldFollow = forceFollow || isChatNearBottom(aiChatMessagesContainer.value);
    forceFollowNextAiChatUpdate = false;
    followAiChatContentResize = shouldFollow;
    if (!shouldFollow) return;

    nextTick(() => {
        if (forceFollow && followAiChatContentResize) {
            scrollChatElementToBottom(aiChatMessagesContainer.value);
        } else if (followAiChatContentResize && isChatNearBottom(aiChatMessagesContainer.value)) {
            scrollChatElementToBottom(aiChatMessagesContainer.value, 'smooth');
        }
    });
}, { flush: 'pre' });

const editingId = ref(null);
const editText = ref('');

function startEdit(msg) {
    editingId.value = msg.id;
    editText.value = msg.message;
}

function cancelEdit() {
    editingId.value = null;
    editText.value = '';
}

function saveEdit(msg) {
    const text = editText.value.trim();
    if (!text) return;

    router.patch(route('chat.update', msg.id), { message: text }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { editingId.value = null; editText.value = ''; },
    });
}

const confirmOpen = ref(false);
const pendingDelete = ref(null);

function deleteMessage(msg) {
    pendingDelete.value = msg;
    confirmOpen.value = true;
}

function confirmDeleteMessage() {
    if (!pendingDelete.value) return;
    router.delete(route('chat.destroy', pendingDelete.value.id), { preserveScroll: true, preserveState: true });
    pendingDelete.value = null;
}

function handleOpenRequest() {
    openAiChat();
}

function askAboutListing(question) {
    aiChatInput.value = question;
    aiChatError.value = '';
    openAiChat();
    nextTick(() => document.querySelector('.ai-chat-panel__input input')?.focus());
}

onMounted(() => {
    if (typeof ResizeObserver !== 'undefined') {
        aiChatResizeObserver = new ResizeObserver(onAiChatContentResize);
        if (aiChatMessageContent.value) aiChatResizeObserver.observe(aiChatMessageContent.value);
    }

    if (aiChatOpen.value) {
        positionAiChatBeforeReveal();
    } else {
        aiChatPositioned.value = true;
    }
    window.addEventListener('open-ai-chat', handleOpenRequest);
    window.addEventListener('bean-origin:chat-optimistic', onOptimisticMessage);
    window.addEventListener('bean-origin:chat-exchange', onChatExchange);
});

function onOptimisticMessage(event) {
    aiChatMessages.value = addOptimisticMessage(aiChatMessages.value, event.detail.snapshot);
}

function onChatExchange(event) {
    aiChatMessages.value = applyChatExchange(aiChatMessages.value, event.detail.messages, event.detail.requestId);
}

onUnmounted(() => {
    aiChatResizeObserver?.disconnect();
    window.removeEventListener('open-ai-chat', handleOpenRequest);
    window.removeEventListener('bean-origin:chat-optimistic', onOptimisticMessage);
    window.removeEventListener('bean-origin:chat-exchange', onChatExchange);
});
</script>

<template>
    <div class="ai-chat-wrap">
        <Transition name="ai-chat-pop">
            <div v-if="aiChatOpen" class="ai-chat-window" :class="{ 'ai-chat-window--positioning': !aiChatPositioned }">
                <div class="ai-chat-window__head">
                    <div class="ai-chat-window__identity">
                        <div class="ai-chat-window__avatar"><el-icon><ChatDotRound /></el-icon></div>
                        <div>
                            <div class="ai-chat-window__name">AI Assistant</div>
                            <div class="ai-chat-window__status"><i></i> Online</div>
                        </div>
                    </div>
                    <div class="ai-chat-window__actions">
                        <Link :href="route('chat.index')" class="ai-chat-window__icon-btn" aria-label="Open full chat page" title="Open full chat page">
                            <el-icon :size="15"><FullScreen /></el-icon>
                        </Link>
                        <button class="ai-chat-window__icon-btn" aria-label="Close chat" @click="aiChatOpen = false">×</button>
                    </div>
                </div>

                <div ref="aiChatMessagesContainer" class="ai-chat-panel__messages" @scroll.passive="onAiChatScroll">
                    <div ref="aiChatMessageContent" class="ai-chat-panel__message-content">
                    <p v-if="!aiChatMessages.length" class="ai-chat-panel__intro">Chat with your subscribed AI agents.</p>

                    <div
                        v-for="msg in aiChatMessages"
                        :key="msg.id"
                        class="ai-chat-row"
                        :class="`ai-chat-row--${msg.role}`"
                    >
                        <div class="ai-chat-msg-wrap">
                            <div v-if="editingId === msg.id" class="ai-chat-edit-box">
                                <el-input v-model="editText" type="textarea" :rows="2" autofocus @keydown.enter.exact.prevent="saveEdit(msg)" />
                                <div class="ai-chat-edit-actions">
                                    <button type="button" class="ai-chat-mini-btn" aria-label="Cancel edit" @click="cancelEdit">
                                        <el-icon :size="12"><Close /></el-icon>
                                    </button>
                                    <button type="button" class="ai-chat-mini-btn ai-chat-mini-btn--primary" aria-label="Save edit" @click="saveEdit(msg)">
                                        <el-icon :size="12"><Check /></el-icon>
                                    </button>
                                </div>
                            </div>

                            <template v-else>
                                <div class="ai-chat-msg" :class="`ai-chat-msg--${msg.role}`">
                                    {{ msg.message }}
                                    <small v-if="msg.pending" class="ai-chat-msg-pending">Sending…</small>
                                    <time v-if="formatChatTimestamp(msg.created_at)" class="ai-chat-msg-time" :datetime="msg.created_at?.replace(' ', 'T')">{{ formatChatTimestamp(msg.created_at) }}</time>
                                </div>
                                <CoffeeDiscoveryResults
                                    v-if="msg.role === 'assistant' && msg.discovery_data"
                                    :snapshot="msg.discovery_data"
                                    :assessment="msg.message"
                                    @ask-question="askAboutListing"
                                />
                                <div class="ai-chat-msg-actions">
                                    <button v-if="msg.role === 'user'" type="button" class="ai-chat-msg-action" aria-label="Edit message" @click="startEdit(msg)">
                                        <el-icon :size="11"><Edit /></el-icon>
                                    </button>
                                    <button type="button" class="ai-chat-msg-action" aria-label="Delete message" @click="deleteMessage(msg)">
                                        <el-icon :size="11"><Delete /></el-icon>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div v-if="aiChatSending" class="ai-chat-working" role="status" aria-live="polite" aria-label="Bean Origin AI is preparing a response">
                        <template v-if="streamedAssistantText">{{ streamedAssistantText }}</template>
                        <template v-else><span class="ai-chat-working__dots"><i></i><i></i><i></i></span> Bean Origin AI is preparing a response…</template>
                    </div>

                    </div>
                </div>

                <div class="ai-chat-panel__input">
                    <el-input
                        v-model="aiChatInput"
                        placeholder="Ask your AI agent…"
                        maxlength="2000"
                        :disabled="aiChatSending"
                        @keydown.enter.prevent="sendAiChatMessage"
                    />
                    <el-button type="primary" circle :disabled="!aiChatInput.trim() || aiChatSending" @click="sendAiChatMessage">
                        <el-icon><Promotion /></el-icon>
                    </el-button>
                </div>
                <div v-if="!aiChatSending && (aiChatError || aiChatPendingSubmission)" class="ai-chat-panel__error" role="status">
                    <span>{{ aiChatError || 'A previous submission may have completed. Retry the original message or send changes as a new message.' }}</span>
                    <button v-if="aiChatPendingSubmission" type="button" :disabled="aiChatSending" @click="sendAiChatMessage(false)">Retry original</button>
                    <button v-if="aiChatPendingSubmission && aiChatInput.trim() && aiChatInput.trim() !== aiChatPendingSubmission.message" type="button" :disabled="aiChatSending" @click="sendAiChatMessage(true)">Send edited as new</button>
                </div>
            </div>
        </Transition>

        <Transition name="ai-chat-fab-pop">
            <el-button
                v-if="!aiChatOpen"
                type="primary"
                circle
                class="ai-chat-fab"
                aria-label="Open AI chat"
                @click="openAiChat"
            >
                <el-icon :size="22"><ChatDotRound /></el-icon>
            </el-button>
        </Transition>
    </div>

    <ConfirmDialog
        v-model="confirmOpen"
        title="Delete Message"
        message="Delete this message? This can't be undone."
        confirm-text="Delete"
        @confirm="confirmDeleteMessage"
    />
</template>

<style scoped>
.ai-chat-wrap {
    position: relative;
    z-index: 200;
}

.ai-chat-fab {
    position: fixed;
    right: 1.5rem;
    bottom: 1.5rem;
    width: 52px;
    height: 52px;
    flex-shrink: 0;
    background: var(--brand-primary);
    border-color: var(--brand-primary);
    box-shadow: 0 8px 24px rgba(13, 99, 27, 0.3);
}

.ai-chat-fab:hover,
.ai-chat-fab:focus {
    background: var(--el-color-primary-dark-2);
    border-color: var(--el-color-primary-dark-2);
}

.ai-chat-window {
    position: fixed;
    right: 1.5rem;
    bottom: 0;
    width: 340px;
    max-width: calc(100vw - 3rem);
    height: min(547px, calc((100vh - 4rem) * 0.855));
    display: flex;
    flex-direction: column;
    background: var(--glass-bg);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border-radius: 18px 18px 0 0;
    overflow: hidden;
    border: 1px solid transparent;
    border-bottom: none;
    background-image: linear-gradient(var(--glass-bg), var(--glass-bg)), linear-gradient(135deg, var(--brand-primary), var(--brand-tertiary));
    background-origin: border-box;
    background-clip: padding-box, border-box;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.14);
}

.ai-chat-window--positioning {
    visibility: hidden;
}

.ai-chat-window__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 14px;
    background: var(--brand-primary);
    color: #fff;
    flex-shrink: 0;
}

.ai-chat-window__identity {
    display: flex;
    align-items: center;
    gap: 10px;
}

.ai-chat-window__avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
}

.ai-chat-window__name {
    font-size: 0.875rem;
    font-weight: 700;
}

.ai-chat-window__status {
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.625rem;
    opacity: 0.85;
}

.ai-chat-window__status i {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #4ade80;
    display: inline-block;
}

.ai-chat-window__actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.ai-chat-window__icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: none;
    color: rgba(255, 255, 255, 0.85);
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
    padding: 2px 4px;
    text-decoration: none;
}

.ai-chat-window__icon-btn:hover {
    color: #fff;
}

.ai-chat-panel__intro {
    font-size: 0.75rem;
    color: var(--text-muted);
    margin: 0;
}

.ai-chat-panel__messages {
    flex: 1;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 10px 14px;
}

.ai-chat-panel__message-content {
    min-height: 100%;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.ai-chat-row {
    display: flex;
    width: 100%;
}

.ai-chat-row--assistant {
    justify-content: flex-start;
}

.ai-chat-row--user {
    justify-content: flex-end;
}

.ai-chat-msg-wrap {
    display: flex;
    flex-direction: column;
    max-width: 85%;
}

.ai-chat-row--user .ai-chat-msg-wrap {
    align-items: flex-end;
}

.ai-chat-working {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--text-muted);
    font-size: 0.75rem;
}

.ai-chat-working__dots {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.ai-chat-working__dots i {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--brand-primary);
    animation: ai-chat-working-pulse 1s ease-in-out infinite;
}

.ai-chat-working__dots i:nth-child(2) { animation-delay: 0.15s; }
.ai-chat-working__dots i:nth-child(3) { animation-delay: 0.3s; }

@keyframes ai-chat-working-pulse {
    0%, 60%, 100% { opacity: 0.35; transform: translateY(0); }
    30% { opacity: 1; transform: translateY(-3px); }
}

.ai-chat-row--assistant .ai-chat-msg-wrap {
    align-items: flex-start;
}

.ai-chat-msg {
    font-size: 0.8125rem;
    line-height: 1.6;
}

.ai-chat-msg--assistant {
    background: none;
    color: var(--text-main);
    padding: 0;
}

.ai-chat-msg--user {
    background: var(--data-surface);
    color: var(--text-main);
    padding: 9px 14px;
    border-radius: 18px;
}

.ai-chat-msg-time {
    display: block;
    margin-top: 3px;
    color: var(--text-muted);
    font-size: 0.625rem;
    line-height: 1.2;
    text-align: right;
}

.ai-chat-msg-actions {
    display: flex;
    gap: 3px;
    margin-top: 3px;
    opacity: 0.5;
    transition: opacity 0.12s;
}

.ai-chat-msg-actions:hover {
    opacity: 1;
}

.ai-chat-msg-action {
    width: 18px;
    height: 18px;
    border-radius: 5px;
    border: none;
    background: none;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.ai-chat-msg-action:hover {
    background: var(--data-surface);
    color: var(--text-main);
}

.ai-chat-edit-box {
    width: 100%;
}

.ai-chat-edit-actions {
    display: flex;
    justify-content: flex-end;
    gap: 5px;
    margin-top: 5px;
}

.ai-chat-mini-btn {
    width: 22px;
    height: 22px;
    border-radius: 6px;
    border: 1px solid var(--border-subtle);
    background: #fff;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.ai-chat-mini-btn:hover {
    background: var(--el-color-primary-light-9);
}

.ai-chat-mini-btn--primary {
    background: var(--brand-primary);
    border-color: var(--brand-primary);
    color: #fff;
}

.ai-chat-mini-btn--primary:hover {
    background: var(--el-color-primary-dark-2);
}

.ai-chat-panel__input {
    display: flex;
    gap: 8px;
    align-items: center;
    padding: 10px 14px;
    border-top: 1px solid var(--border-subtle);
    flex-shrink: 0;
}

.ai-chat-panel__error {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 0 14px 10px;
    color: var(--el-color-danger);
    font-size: 12px;
}

.ai-chat-panel__error button {
    border: 0;
    background: transparent;
    color: var(--el-color-primary);
    font: inherit;
    font-weight: 600;
    cursor: pointer;
}

.ai-chat-pop-enter-active,
.ai-chat-pop-leave-active {
    transition: opacity 0.22s ease, transform 0.22s ease;
    transform-origin: bottom right;
}

.ai-chat-pop-enter-from,
.ai-chat-pop-leave-to {
    opacity: 0;
    transform: translateY(32px) scale(0.96);
}

.ai-chat-fab-pop-enter-active,
.ai-chat-fab-pop-leave-active {
    transition: opacity 0.15s ease, transform 0.15s ease;
}

.ai-chat-fab-pop-enter-from,
.ai-chat-fab-pop-leave-to {
    opacity: 0;
    transform: scale(0.8);
}
</style>

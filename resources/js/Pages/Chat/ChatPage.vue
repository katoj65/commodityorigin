<script setup>
import { nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/MainLayout.vue';
import CoffeeDiscoveryResults from '@/Components/Chat/CoffeeDiscoveryResults.vue';
import { addOptimisticMessage, applyChatExchange, createNewSubmissionSnapshot, createRequestId, createSubmissionSnapshot, draftAfterSuccessfulSubmission, formatChatTimestamp, publishChatExchange, publishOptimisticMessage, restoreChatDraft, retrySubmissionSnapshot, storeChatDraft } from './chatSubmission.js';
import { chatSubmissionError, submitChatMessage } from './chatApi.js';
import {
    MagicStick, Search, Download, Service, ShoppingCart, Sell,
    Document, Clock, TrendCharts, Paperclip, Memo, Microphone, Promotion,
    User, CoffeeCup,
} from '@element-plus/icons-vue';

/* Suggested prompts shown below the conversation. */
const QUICK_PILLS = reactive([
    { key: 'find', label: 'Find Coffee', icon: Search, active: false },
    { key: 'buy', label: 'Buy Coffee', icon: ShoppingCart, active: true },
    { key: 'sell', label: 'Sell Coffee', icon: Sell, active: false },
    { key: 'rfq', label: 'Draft RFQ', icon: Document, active: false },
    { key: 'trades', label: 'Check My Trades', icon: Clock, active: false },
    { key: 'trends', label: 'Market Trends', icon: TrendCharts, active: false },
]);

function selectPill(pill) {
    QUICK_PILLS.forEach((p) => { p.active = p.key === pill.key; });
}

const page = usePage();
const chatMessages = ref([...(page.props.chatMessages ?? [])]);
const chatSending = ref(false);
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
const chatStream = ref(null);
const chatMessagesEnd = ref(null);
const chatInput = ref(null);

function askAboutListing(question) {
    chatForm.message = question;
    chatForm.clearErrors('message');
    nextTick(() => chatInput.value?.focus());
}

function scrollChatToBottom() {
    nextTick(() => {
        if (chatStream.value) {
            chatStream.value.scrollTo({ top: chatStream.value.scrollHeight, behavior: 'smooth' });
            return;
        }

        chatMessagesEnd.value?.scrollIntoView({ behavior: 'smooth', block: 'end' });
    });
}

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
    chatMessages.value = addOptimisticMessage(chatMessages.value, snapshot);
    publishOptimisticMessage(snapshot);
    scrollChatToBottom();
    try {
        const exchange = await submitChatMessage(snapshot);
        chatMessages.value = applyChatExchange(chatMessages.value, exchange, snapshot.requestId);
        publishChatExchange(snapshot, exchange);
        const nextDraft = draftAfterSuccessfulSubmission(chatForm.message, snapshot);
        pendingSubmission.value = null;
        chatForm.message = nextDraft.draft;
        chatForm.request_id = nextDraft.requestId;
        chatForm.clearErrors();
    } catch (error) {
        chatForm.setError('message', chatSubmissionError(error));
    } finally {
        chatSending.value = false;
        scrollChatToBottom();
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

watch(() => chatMessages.value.length, scrollChatToBottom);

function onOptimisticMessage(event) {
    chatMessages.value = addOptimisticMessage(chatMessages.value, event.detail.snapshot);
}

function onChatExchange(event) {
    chatMessages.value = applyChatExchange(chatMessages.value, event.detail.messages, event.detail.requestId);
}

const marketSearchQuery = ref('');
const marketSearchResults = ref([]);
const marketSearchLoading = ref(false);
const marketSearchError = ref(false);
let marketSearchTimer;
let marketSearchRequest;

watch(marketSearchQuery, (value) => {
    if (marketSearchTimer) window.clearTimeout(marketSearchTimer);
    marketSearchRequest?.abort();

    const query = value.trim();
    marketSearchResults.value = [];
    marketSearchError.value = false;
    if (query.length < 2) {
        marketSearchLoading.value = false;
        return;
    }

    marketSearchLoading.value = true;
    marketSearchTimer = window.setTimeout(async () => {
        marketSearchRequest = new AbortController();
        try {
            const response = await fetch(route('chat.search', { q: query }), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: marketSearchRequest.signal,
            });
            if (!response.ok) throw new Error('Market search failed.');
            const payload = await response.json();
            marketSearchResults.value = Array.isArray(payload.results) ? payload.results : [];
        } catch (error) {
            if (error.name !== 'AbortError') marketSearchError.value = true;
        } finally {
            marketSearchLoading.value = false;
        }
    }, 220);
});

onBeforeUnmount(() => {
    window.removeEventListener('bean-origin:chat-optimistic', onOptimisticMessage);
    window.removeEventListener('bean-origin:chat-exchange', onChatExchange);
    if (marketSearchTimer) window.clearTimeout(marketSearchTimer);
    marketSearchRequest?.abort();
});

onMounted(() => {
    window.addEventListener('bean-origin:chat-optimistic', onOptimisticMessage);
    window.addEventListener('bean-origin:chat-exchange', onChatExchange);
});
</script>

<template>
    <MainLayout title="AI Assistant">
        <div class="chat-page">
            <div class="chat-workspace">
                <!-- CENTER PANEL: chat workspace -->
                <main class="chat-panel-col chat-panel-col--center">
                    <div class="chat-canvas__head">
                        <div class="chat-canvas__identity">
                            <div class="chat-canvas__avatar"><el-icon :size="20"><CoffeeCup /></el-icon></div>
                            <div>
                                <div class="chat-canvas__name-row">
                                    <span class="chat-canvas__name">Bean Origin AI</span>
                                    <span class="chat-canvas__agent-badge"><span class="chat-left__dot" />AI Commerce Agent</span>
                                </div>
                                <span class="chat-canvas__desc">Discover · Compare · Trade Commodities</span>
                            </div>
                        </div>
                        <div class="chat-canvas__actions">
                            <button type="button" class="chat-text-btn"><el-icon :size="14"><Download /></el-icon> Export Deal</button>
                            <button type="button" class="chat-specialist-btn"><el-icon :size="14"><Service /></el-icon> Connect Specialist</button>
                        </div>
                    </div>

                    <div v-if="chatMessages.length === 0" ref="chatStream" class="chat-stream chat-stream--empty" aria-live="polite">
                        <div class="chat-empty-state">
                            <div class="chat-avatar chat-avatar--ai"><el-icon :size="20"><MagicStick /></el-icon></div>
                            <h2>Start a conversation</h2>
                            <p>Your messages and the assistant’s replies will appear here.</p>
                        </div>
                    </div>
                    <div v-else ref="chatStream" class="chat-stream chat-stream--live" aria-live="polite">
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
                                        @ask-question="askAboutListing"
                                    />
                                </div>
                            </template>
                        </div>
                        <div v-if="chatSending" class="chat-row chat-row--ai" role="status" aria-live="polite" aria-label="Bean Origin AI is preparing a response">
                            <div class="chat-avatar chat-avatar--ai"><el-icon :size="17"><MagicStick /></el-icon></div>
                            <div class="chat-working"><span class="chat-working__dots"><i></i><i></i><i></i></span> Bean Origin AI is preparing a response…</div>
                        </div>
                        <div ref="chatMessagesEnd" aria-hidden="true"></div>
                    </div>

                    <div class="chat-quick-pills">
                        <button
                            v-for="pill in QUICK_PILLS"
                            :key="pill.key"
                            type="button"
                            class="chat-quick-pill"
                            :class="{ 'chat-quick-pill--active': pill.active }"
                            @click="selectPill(pill)"
                        >
                            <el-icon :size="13"><component :is="pill.icon" /></el-icon> {{ pill.label }}
                        </button>
                    </div>

                </main>

                <!-- RIGHT PANEL: commerce context drawer -->
                <aside class="chat-panel-col chat-panel-col--right">
                    <div class="chat-search-wrap">
                        <div class="chat-search">
                            <el-icon :size="14" class="chat-search__icon"><Search /></el-icon>
                            <input
                                v-model="marketSearchQuery"
                                type="search"
                                class="chat-search__input"
                                placeholder="Search market items..."
                                aria-label="Search market items by title or type"
                                aria-autocomplete="list"
                                :aria-expanded="marketSearchQuery.trim().length >= 2"
                                aria-controls="chat-market-search-results"
                            />
                        </div>
                        <div
                            v-if="marketSearchQuery.trim().length >= 2"
                            id="chat-market-search-results"
                            class="chat-search-results"
                            role="listbox"
                        >
                            <div v-if="marketSearchLoading" class="chat-search-results__message">Searching market items…</div>
                            <div v-else-if="marketSearchError" class="chat-search-results__message chat-search-results__message--error">Search is unavailable. Try again.</div>
                            <div v-else-if="marketSearchResults.length === 0" class="chat-search-results__message">No matching market items.</div>
                            <a
                                v-for="item in marketSearchResults"
                                :key="item.id"
                                :href="item.url"
                                class="chat-search-result"
                                role="option"
                            >
                                <span class="chat-search-result__title">{{ item.title }}</span>
                                <span class="chat-search-result__meta">
                                    <span>{{ item.type || 'Market item' }}</span>
                                    <span v-if="item.lot_code">{{ item.lot_code }}</span>
                                </span>
                            </a>
                        </div>
                    </div>

                    <div class="chat-right__section chat-context-empty">
                        <span class="chat-label">Chat context</span>
                        <p>Relevant details will appear here when available.</p>
                    </div>
                </aside>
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
.chat-page { display: flex; flex-direction: column; gap: 16px; padding-bottom: 100px; margin-top: -28px; }
.chat-label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: var(--dp-on-surface-variant); }
.chat-mono { font-family: var(--dp-font-mono); }

@keyframes chat-pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.35; } }

.chat-tag { display: inline-flex; align-items: center; gap: 4px; padding: 2px 9px; border-radius: 5px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; }
.chat-tag--sm { padding: 1px 7px; font-size: 9px; }
.chat-tag--emphasis { background: var(--dp-primary-container); color: var(--dp-on-primary-container); }
.chat-tag--positive { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }
.chat-tag--neutral { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }

/* Workspace grid */
.chat-workspace { display: grid; grid-template-columns: 1fr 300px; gap: 16px; align-items: start; }
.chat-panel-col { background: var(--dp-surface-container-lowest); border-radius: 12px; }
.chat-left__dot { width: 6px; height: 6px; border-radius: 50%; background: var(--dp-primary); flex-shrink: 0; }

/* Center panel */
.chat-panel-col--center { display: flex; flex-direction: column; overflow: hidden; }
.chat-canvas__head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px; flex-wrap: wrap; }
.chat-canvas__identity { display: flex; align-items: center; gap: 10px; }
.chat-canvas__avatar { width: 36px; height: 36px; border-radius: 9px; background: var(--dp-primary-container); color: var(--dp-on-primary-container); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.chat-canvas__name-row { display: flex; align-items: center; gap: 8px; }
.chat-canvas__name { font-size: 13px; font-weight: 800; color: var(--dp-on-surface); }
.chat-canvas__agent-badge { display: flex; align-items: center; gap: 5px; font-size: 10px; font-weight: 700; color: var(--dp-on-secondary-container); background: var(--dp-secondary-container); padding: 2px 9px; border-radius: 999px; }
.chat-canvas__desc { font-size: var(--dp-content-font-size); color: var(--dp-on-surface-variant); font-weight: 600; }
.chat-canvas__actions { display: flex; align-items: center; gap: 8px; }
.chat-text-btn { display: flex; align-items: center; gap: 6px; height: 32px; padding: 0 10px; border-radius: 8px; border: none; background: transparent; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); font-weight: 600; cursor: pointer; }
.chat-text-btn:hover { background: var(--dp-surface-container-low); }
.chat-specialist-btn { display: flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px; border-radius: 8px; border: none; background: var(--dp-primary-container); color: var(--dp-on-primary-container); font-size: var(--dp-content-font-size); font-weight: 700; cursor: pointer; }
.chat-specialist-btn:hover { opacity: 0.9; }

.chat-stream { padding: 4px 20px 20px; display: flex; flex-direction: column; gap: 22px; }
.chat-stream--empty { flex: 1; min-height: 260px; align-items: center; justify-content: center; }
.chat-empty-state { display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 28px 20px; text-align: center; }
.chat-empty-state h2 { margin: 0; color: var(--dp-on-surface); font-size: 16px; font-weight: 700; }
.chat-empty-state p, .chat-context-empty p { margin: 0; color: var(--dp-on-surface-variant); font-size: var(--dp-content-font-size); }
.chat-row { display: flex; gap: 10px; }
.chat-row--user { justify-content: flex-end; }
.chat-row--ai { justify-content: flex-start; align-items: flex-start; }
.chat-avatar { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 2px; }
.chat-avatar--user { background: var(--dp-surface-container-high); color: var(--dp-on-surface-variant); }
.chat-avatar--ai { width: 32px; height: 32px; border-radius: 9px; background: var(--dp-primary); color: var(--dp-on-primary); }

.chat-bubble { max-width: 34rem; }
.chat-bubble--user { background: var(--dp-primary); color: var(--dp-on-primary); border-radius: 12px 12px 0 12px; padding: 11px 14px; }
.chat-bubble--user p { margin: 0; font-size: var(--dp-content-font-size); line-height: 1.55; font-weight: 500; }
.chat-bubble__meta { display: flex; align-items: center; justify-content: flex-end; gap: 6px; margin-top: 6px; font-size: 10px; font-family: var(--dp-font-mono); opacity: 0.75; }

.chat-turn { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 14px; }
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

.chat-quick-pills { display: flex; align-items: center; gap: 6px; padding: 10px 18px 16px; overflow-x: auto; }
.chat-quick-pill { display: inline-flex; align-items: center; gap: 5px; flex-shrink: 0; padding: 5px 11px; border-radius: 999px; border: none; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: 11px; font-weight: 600; cursor: pointer; }
.chat-quick-pill:hover { background: var(--dp-surface-container-high); }
.chat-quick-pill--active { background: var(--dp-secondary-container); color: var(--dp-on-secondary-container); }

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
.chat-composer__grid { display: grid; grid-template-columns: 1fr 300px; gap: 16px; padding: 12px 64px 14px; }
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

/* Right panel */
.chat-panel-col--right { display: flex; flex-direction: column; gap: 16px; padding: 16px; }

.chat-search-wrap { position: relative; z-index: 5; }
.chat-search { position: relative; display: flex; align-items: center; }
.chat-search__icon { position: absolute; left: 10px; color: var(--dp-outline); }
.chat-search__input { width: 100%; height: 34px; padding: 0 10px 0 30px; border-radius: 8px; border: none; background: var(--dp-surface-container-low); font-size: var(--dp-content-font-size); color: var(--dp-on-surface); font-family: var(--dp-font-sans); }
.chat-search__input:focus { outline: none; background: var(--dp-surface-container-high); }
.chat-search-results { position: absolute; top: calc(100% + 5px); right: 0; left: 0; max-height: 260px; overflow-y: auto; border: 1px solid var(--dp-outline-variant); border-radius: 9px; background: var(--dp-surface-container-lowest); box-shadow: 0 8px 22px rgb(0 0 0 / 12%); }
.chat-search-results__message { padding: 11px 12px; color: var(--dp-on-surface-variant); font-size: 11px; }
.chat-search-results__message--error { color: var(--dp-error); }
.chat-search-result { display: flex; flex-direction: column; gap: 4px; padding: 9px 12px; color: var(--dp-on-surface); text-decoration: none; }
.chat-search-result + .chat-search-result { border-top: 1px solid var(--dp-outline-variant); }
.chat-search-result:hover, .chat-search-result:focus-visible { outline: none; background: var(--dp-surface-container-low); }
.chat-search-result__title { overflow: hidden; font-size: 11px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.chat-search-result__meta { display: flex; justify-content: space-between; gap: 8px; color: var(--dp-on-surface-variant); font-size: 10px; }

.chat-right__section { display: flex; flex-direction: column; gap: 8px; }
.chat-right__section-head { display: flex; align-items: center; justify-content: space-between; }
.chat-spec-box { background: var(--dp-surface-container-low); padding: 11px; border-radius: 10px; display: flex; flex-direction: column; gap: 6px; }
.chat-spec-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; font-size: var(--dp-content-font-size); }
.chat-spec-row span { color: var(--dp-on-surface-variant); }
.chat-spec-row strong { text-align: right; color: var(--dp-on-surface); font-weight: 600; }
.chat-spec-row__accent { color: var(--dp-primary) !important; }

.chat-active-lot { background: var(--dp-surface-container-low); padding: 11px; border-radius: 10px; display: flex; flex-direction: column; gap: 10px; }
.chat-active-lot__top { display: flex; align-items: center; gap: 9px; }
.chat-active-lot__title { display: block; font-size: 12px; font-weight: 800; color: var(--dp-on-surface); }
.chat-active-lot__sub { display: block; font-size: 10px; color: var(--dp-on-surface-variant); }
.chat-active-lot__stats { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.chat-active-lot__stat { background: var(--dp-surface-container-lowest); padding: 7px 9px; border-radius: 8px; display: flex; flex-direction: column; gap: 2px; }
.chat-active-lot__stat strong { font-size: 12px; }
.chat-sparkline { background: var(--dp-surface-container-lowest); padding: 8px 9px; border-radius: 8px; display: flex; flex-direction: column; gap: 4px; }
.chat-sparkline__head { display: flex; align-items: center; justify-content: space-between; font-size: 10px; color: var(--dp-on-surface-variant); font-weight: 600; }
.chat-sparkline__svg { width: 100%; height: 28px; stroke: var(--dp-primary); }
.chat-sparkline__svg circle { fill: var(--dp-primary); }
.chat-active-lot__ready { display: flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 700; color: var(--dp-primary); }

.chat-agent-list { display: flex; flex-direction: column; gap: 6px; }
.chat-agent-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 7px 10px; border-radius: 7px; background: var(--dp-surface-container-low); }
.chat-agent-row__left { display: flex; align-items: center; gap: 8px; font-size: var(--dp-content-font-size); font-weight: 600; color: var(--dp-on-surface); }
.chat-agent-row__status { font-size: 10px; font-weight: 700; }
.chat-agent-row__status--positive { color: var(--dp-primary); }
.chat-agent-row__status--pending { color: var(--dp-on-surface-variant); }
.chat-agent-row__status--neutral { color: var(--dp-on-surface-variant); font-weight: 500; }

.chat-quick-actions { display: flex; flex-direction: column; gap: 7px; }
.chat-quick-action { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 9px 11px; border-radius: 8px; border: none; background: var(--dp-surface-container-low); color: var(--dp-on-surface); font-size: var(--dp-content-font-size); font-weight: 700; cursor: pointer; }
.chat-quick-action:hover { background: var(--dp-surface-container-high); }
.chat-quick-action span { display: flex; align-items: center; gap: 8px; }
.chat-quick-action--specialist { background: var(--dp-primary-container); color: var(--dp-on-primary-container); justify-content: center; }
.chat-quick-action--specialist:hover { opacity: 0.9; }

@media (max-width: 1279.98px) {
    .chat-composer { left: 0; }
    .chat-composer__grid { padding-left: 24px; padding-right: 24px; }
}
@media (max-width: 1024px) {
    .chat-workspace { grid-template-columns: 1fr; }
    .chat-panel-col--right { order: -1; }
    .chat-composer__grid { grid-template-columns: 1fr; }
    .chat-composer__slot { grid-column: 1; }
}
@media (max-width: 767.98px) {
    .chat-composer__grid { padding-left: 16px; padding-right: 16px; }
}
@media (max-width: 479.98px) {
    .chat-composer__grid { padding-left: 12px; padding-right: 12px; }
}
</style>

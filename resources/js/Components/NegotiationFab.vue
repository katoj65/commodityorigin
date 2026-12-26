<script setup>
import axios from 'axios';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import ProposalSubmissionForm from '@/Components/ProposalSubmissionForm.vue';

const props = defineProps({
    offerId: { type: [Number, String], default: null },
    contextType: { type: String, default: null },
    contextId: { type: [Number, String], default: null },
    conversationId: { type: [Number, String], default: null },
    initiallyOpen: { type: Boolean, default: false },
});

const emit = defineEmits(['opened', 'closed', 'restored', 'conversation-created', 'message-updated']);
const page = usePage();
const userId = computed(() => page.props.auth?.user?.id ?? 'guest');
const stateKey = computed(() => `bean-origin-conversation-${userId.value}`);
const activeOfferProfileId = computed(() => page.component === 'Exchange/OfferProfile'
    ? Number(page.props.offer?.id) || null
    : null);
const conversation = ref(null);
const messagesBody = ref(null);
const shouldAutoScrollMessages = ref(true);
const inbox = ref([]);
const inboxLoading = ref(false);
const inboxError = ref('');
const inboxFilter = ref('all');
const isOpen = ref(false);
const loading = ref(false);
const sending = ref(false);
const deletingMessageId = ref(null);
const message = ref('');
const focusedMessageId = ref(null);
const error = ref('');
const proposalOpen = ref(false);
const proposalResult = ref(null);
let refreshTimer = null;
let conversationFetchSequence = 0;
let conversationOpenSequence = 0;
let latestInterestRequestSequence = 0;
let inboxFetchSequence = 0;

const isBuyer = computed(() => Number(conversation.value?.buyer?.id) === Number(userId.value));
const proposalContextMismatch = computed(() => Boolean(isBuyer.value
    && activeOfferProfileId.value
    && Number(conversation.value?.context?.offer_id) !== activeOfferProfileId.value));
const proposalTargetOfferId = computed(() => activeOfferProfileId.value || conversation.value?.context?.offer_id || null);
const otherParty = computed(() => isBuyer.value ? conversation.value?.seller : conversation.value?.buyer);
const unreadTotal = computed(() => inbox.value.reduce((total, item) => total + Number(item.unread_count || 0), 0));
const filteredInbox = computed(() => inboxFilter.value === 'unread'
    ? inbox.value.filter((item) => Number(item.unread_count || 0) > 0)
    : inbox.value);

watch(proposalContextMismatch, (mismatch) => {
    if (mismatch) proposalOpen.value = false;
});

function toggleProposalForm() {
    if (proposalResult.value) return;
    const context = conversation.value?.context;
    if (!context?.market_id || !context?.crop_type) return;
    proposalOpen.value = !proposalOpen.value;
}

async function onProposalSubmitted(result) {
    proposalResult.value = result;
    proposalOpen.value = false;
    window.dispatchEvent(new CustomEvent('bean-origin:offer-proposal-submitted', {
        detail: { offerId: result.offer_id, marketId: result.market_id },
    }));
    if (conversation.value?.id) await fetchConversation(conversation.value.id, false);
    fetchInbox();
}

async function scrollMessagesToBottom() {
    await nextTick();
    if (messagesBody.value) {
        messagesBody.value.scrollTop = messagesBody.value.scrollHeight;
        shouldAutoScrollMessages.value = true;
    }
}

function trackMessageScroll() {
    const body = messagesBody.value;
    if (!body) return;

    shouldAutoScrollMessages.value = body.scrollHeight - body.scrollTop - body.clientHeight < 48;
}

watch(
    () => {
        const messages = conversation.value?.messages || [];
        return [conversation.value?.id, messages.length, messages[messages.length - 1]?.id];
    },
    (next, previous) => {
        const conversationChanged = next[0] !== previous?.[0];
        if (conversation.value?.id && (conversationChanged || shouldAutoScrollMessages.value)) scrollMessagesToBottom();
    },
    { flush: 'post' },
);

function saveState() {
    const saved = JSON.stringify({ id: conversation.value?.id ?? null, open: isOpen.value });
    try {
        localStorage.setItem(stateKey.value, saved);
        try { sessionStorage.removeItem(stateKey.value); } catch { /* local storage is the primary state store */ }
    } catch {
        try {
            sessionStorage.setItem(stateKey.value, saved);
        } catch {
            // Conversation persistence still lives on the server when browser storage is unavailable.
        }
    }
}

function clearSavedState(key = stateKey.value) {
    try { localStorage.removeItem(key); } catch { /* Storage may be unavailable in private browsing. */ }
    try { sessionStorage.removeItem(key); } catch { /* Storage may be unavailable in private browsing. */ }
}

function readSavedState() {
    let saved = null;
    try { saved = localStorage.getItem(stateKey.value); } catch { /* Try tab-scoped storage below. */ }
    if (!saved) {
        try { saved = sessionStorage.getItem(stateKey.value); } catch { /* Conversation can still be reopened from the inbox. */ }
    }
    if (!saved) return null;

    try {
        const state = JSON.parse(saved);
        try { localStorage.setItem(stateKey.value, saved); } catch { /* Keep the session-scoped fallback. */ }
        return state;
    } catch {
        clearSavedState();
        return null;
    }
}

watch(
    () => [conversation.value?.id, isOpen.value],
    saveState,
    { flush: 'sync' },
);

watch(userId, (nextUserId, previousUserId) => {
    if (String(nextUserId) === String(previousUserId)) return;

    conversationFetchSequence += 1;
    conversationOpenSequence += 1;
    inboxFetchSequence += 1;
    conversation.value = null;
    inbox.value = [];
    isOpen.value = false;
    loading.value = false;
    message.value = '';

    if (previousUserId && previousUserId !== 'guest') {
        clearSavedState(`bean-origin-conversation-${previousUserId}`);
    }
    if (nextUserId !== 'guest') fetchInbox();
}, { flush: 'sync' });

async function fetchConversation(id, markRead = false, expectedOfferId = null) {
    if (!id) return false;
    const fetchSequence = ++conversationFetchSequence;
    const requestedConversationId = Number(id);
    loading.value = Number(conversation.value?.id) !== requestedConversationId || !Array.isArray(conversation.value?.messages);
    error.value = '';
    try {
        const { data } = await axios.get(route('negotiation-conversations.show', id), { params: markRead ? { mark_read: 1 } : {} });
        if (fetchSequence !== conversationFetchSequence || Number(conversation.value?.id) !== requestedConversationId) return;
        if (expectedOfferId && Number(data.context?.id) !== Number(expectedOfferId)) {
            conversation.value = null;
            clearSavedState();
            error.value = 'This conversation belongs to a different coffee offer. Please reopen the selected offer conversation.';
            return false;
        }
        conversation.value = data;
        saveState();
        return true;
    } catch (requestError) {
        if (fetchSequence !== conversationFetchSequence || Number(conversation.value?.id) !== requestedConversationId) return;
        error.value = requestError.response?.data?.message || 'This conversation could not be loaded.';
        if ([401, 403, 404].includes(requestError.response?.status)) {
            conversation.value = null;
            clearSavedState();
        }
        return false;
    } finally {
        if (fetchSequence === conversationFetchSequence) loading.value = false;
    }
}

async function fetchInbox() {
    const sequence = ++inboxFetchSequence;
    inboxLoading.value = true;
    inboxError.value = '';
    try {
        const { data } = await axios.get(route('negotiation-conversations.index'));
        if (sequence !== inboxFetchSequence) return;
        inbox.value = Array.isArray(data.conversations) ? data.conversations : [];
    } catch (requestError) {
        if (sequence !== inboxFetchSequence) return;
        inboxError.value = requestError.response?.data?.message || 'Your conversations could not be loaded.';
    } finally {
        if (sequence === inboxFetchSequence) inboxLoading.value = false;
    }
}

async function openConversation(id, offerId = null) {
    if (!id && !offerId) return;
    const openSequence = ++conversationOpenSequence;
    if (offerId || (id && Number(conversation.value?.id) !== Number(id))) {
        proposalOpen.value = false;
        proposalResult.value = null;
    }
    error.value = '';
    message.value = '';
    focusedMessageId.value = null;
    if (id) {
        conversation.value = { id };
        isOpen.value = true;
        saveState();
        const opened = await fetchConversation(id, true, offerId);
        if (openSequence !== conversationOpenSequence || Number(conversation.value?.id) !== Number(id)) return;
        if (opened) fetchInbox();
        emit('opened', conversation.value);
        return;
    }

    conversation.value = null;
    isOpen.value = true;
    loading.value = true;
    try {
        const { data } = await axios.post(route('offers.express-interest', offerId));
        if (openSequence !== conversationOpenSequence) return;
        conversation.value = data.conversation;
        isOpen.value = true;
        saveState();
        fetchInbox();
        emit(data.created ? 'conversation-created' : 'opened', conversation.value);
        emit('opened', conversation.value);
    } catch (requestError) {
        if (openSequence !== conversationOpenSequence) return;
        const errors = requestError.response?.data?.errors;
        error.value = errors ? Object.values(errors).flat()[0] : requestError.response?.data?.message || 'Your interest could not be started.';
    } finally {
        if (openSequence === conversationOpenSequence) loading.value = false;
    }
}

function openFromEvent(event) {
    const requestSequence = Number(event.detail?.requestSequence) || 0;
    if (requestSequence && requestSequence < latestInterestRequestSequence) return;
    if (requestSequence) latestInterestRequestSequence = requestSequence;
    openConversation(event.detail?.conversationId, event.detail?.offerId);
}

function restoreSavedState() {
    fetchInbox();
    const state = readSavedState();
    const id = props.conversationId || state?.id;
    if (!id) {
        isOpen.value = props.initiallyOpen || Boolean(state?.open);
        return;
    }
    conversation.value = { id };
    isOpen.value = props.initiallyOpen || Boolean(state?.open);
    saveState();
    fetchConversation(id, isOpen.value);
}

function toggleChat() {
    isOpen.value = !isOpen.value;
    saveState();
    if (isOpen.value) {
        if (conversation.value?.id) {
            fetchConversation(conversation.value.id, true);
            fetchInbox();
            emit('restored', conversation.value);
        } else {
            fetchInbox();
        }
    } else if (!isOpen.value) {
        emit('closed', conversation.value);
    }
}

function openInbox() {
    conversationFetchSequence += 1;
    conversationOpenSequence += 1;
    conversation.value = null;
    proposalOpen.value = false;
    proposalResult.value = null;
    isOpen.value = true;
    error.value = '';
    saveState();
    fetchInbox();
}

function openInboxConversation(item) {
    if (!item?.id) return;
    openConversation(item.id);
}

async function sendMessage() {
    const text = message.value.trim();
    const conversationId = conversation.value?.id;
    if (!text || sending.value || !conversationId) return;
    sending.value = true;
    error.value = '';
    try {
        const { data } = await axios.post(route('negotiation-conversations.messages.store', conversationId), { message: text });
        if (Number(conversation.value?.id) !== Number(conversationId)) return;
        conversation.value = data;
        message.value = '';
        saveState();
        fetchInbox();
        emit('message-updated', data);
    } catch (requestError) {
        if (Number(conversation.value?.id) !== Number(conversationId)) return;
        const errors = requestError.response?.data?.errors;
        error.value = errors ? Object.values(errors).flat()[0] : requestError.response?.data?.message || 'Your message could not be sent.';
    } finally {
        sending.value = false;
    }
}

async function deleteMessage(item) {
    const conversationId = conversation.value?.id;
    if (!item?.can_delete || deletingMessageId.value || !conversationId) return;
    deletingMessageId.value = item.id;
    error.value = '';
    try {
        const { data } = await axios.delete(route('negotiation-conversations.messages.destroy', [conversationId, item.id]));
        if (Number(conversation.value?.id) !== Number(conversationId)) return;
        conversation.value = data;
        saveState();
        fetchInbox();
        emit('message-updated', data);
    } catch (requestError) {
        if (Number(conversation.value?.id) !== Number(conversationId)) return;
        error.value = requestError.response?.data?.message || 'Your message could not be deleted.';
    } finally {
        deletingMessageId.value = null;
    }
}

function focusMessage(item) {
    focusedMessageId.value = item.id;
}

function blurMessageOnPointer(item, event) {
    if (!event.currentTarget.matches(':focus-within') && focusedMessageId.value === item.id) {
        focusedMessageId.value = null;
    }
}

function blurMessageOnFocus(item, event) {
    if (!event.currentTarget.contains(event.relatedTarget) && focusedMessageId.value === item.id) {
        focusedMessageId.value = null;
    }
}

function prettyDate(value) {
    return value ? new Date(value).toLocaleString() : '';
}

function previewTime(value) {
    if (!value) return '';
    const date = new Date(value);
    const today = new Date();
    const sameDay = date.getFullYear() === today.getFullYear()
        && date.getMonth() === today.getMonth()
        && date.getDate() === today.getDate();
    return sameDay
        ? date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })
        : date.toLocaleDateString([], { month: 'short', day: 'numeric' });
}

onMounted(() => {
    window.addEventListener('bean-origin:open-negotiation', openFromEvent);
    window.addEventListener('pagehide', saveState);
    restoreSavedState();
    refreshTimer = window.setInterval(() => {
        fetchInbox();
        if (conversation.value?.id && !sending.value) fetchConversation(conversation.value.id, isOpen.value);
    }, 8000);
});

onBeforeUnmount(() => {
    window.removeEventListener('bean-origin:open-negotiation', openFromEvent);
    window.removeEventListener('pagehide', saveState);
    if (refreshTimer) window.clearInterval(refreshTimer);
});
</script>

<template>
    <aside v-if="isOpen && userId !== 'guest'" id="negotiation-fab-chat" class="negotiation-fab__chat" aria-label="Private trading conversations" aria-live="polite">
        <header class="negotiation-drawer__header">
            <div class="negotiation-drawer__heading">
                <span class="negotiation-drawer__icon"><i class="bi bi-chat-dots" aria-hidden="true" /></span>
                <div>
                    <span class="negotiation-drawer__eyebrow">Private trading conversation</span>
                    <strong>{{ conversation ? (otherParty?.business_name || otherParty?.name || 'Trading participant') : 'Conversations' }}</strong>
                    <small v-if="conversation">{{ conversation.context?.label }} · {{ conversation.context?.title }}</small>
                    <small v-else>Latest message from each participant</small>
                </div>
            </div>
            <button v-if="conversation" type="button" class="negotiation-drawer__back" @click="openInbox"><i class="bi bi-arrow-left" aria-hidden="true" /> All chats</button>
        </header>

        <div v-if="loading && conversation" class="negotiation-drawer__state">Loading conversation…</div>
        <template v-else-if="conversation">
            <div class="negotiation-drawer__offer">
                <a v-if="conversation.context?.url" class="negotiation-drawer__offer-title" :href="conversation.context.url"><i class="bi bi-cup-hot" aria-hidden="true" />{{ conversation.context.title }} <span>{{ conversation.context.label }}</span></a>
                <div class="negotiation-drawer__offer-meta">
                    <span v-if="conversation.context?.origin">{{ conversation.context.origin }}</span>
                    <span v-if="conversation.context?.quantity">{{ Number(conversation.context.quantity).toLocaleString() }} {{ conversation.context.unit }}</span>
                    <span v-if="conversation.context?.price">{{ conversation.context.currency }} {{ Number(conversation.context.price).toLocaleString() }} / {{ conversation.context.unit }}</span>
                    <span v-if="conversation.context?.incoterm">{{ conversation.context.incoterm }}</span>
                    <span v-if="conversation.context?.delivery_location">{{ conversation.context.delivery_location }}</span>
                </div>
                <div class="negotiation-drawer__participants">
                    <span><b>Buyer</b>{{ conversation.buyer?.business_name || conversation.buyer?.name || 'Buyer' }}</span>
                    <span><b>Seller</b>{{ conversation.seller?.business_name || conversation.seller?.name || 'Seller' }}</span>
                </div>
                <button
                    v-if="isBuyer && !proposalContextMismatch && conversation.context?.type?.endsWith('Offer') && conversation.context?.url && conversation.context?.market_id && conversation.context?.crop_type && conversation.context?.status === 'pending'"
                    type="button"
                    class="negotiation-drawer__proposal"
                    :disabled="Boolean(proposalResult)"
                    :aria-expanded="proposalOpen"
                    @click="toggleProposalForm"
                >
                    {{ proposalResult ? 'Proposal submitted' : proposalOpen ? 'Close proposal form' : 'Submit a proposal' }}
                    <i :class="proposalOpen ? 'bi bi-chevron-up' : 'bi bi-pencil-square'" aria-hidden="true" />
                </button>
                <p v-if="proposalContextMismatch" class="negotiation-drawer__context-notice">This chat is for another offer. Open the conversation from the offer page before submitting its proposal.</p>
                <ProposalSubmissionForm
                    v-if="proposalOpen"
                    :context="conversation.context"
                    :conversation-id="conversation.id"
                    :offer-id="proposalTargetOfferId"
                    @submitted="onProposalSubmitted"
                    @cancel="proposalOpen = false"
                />
                <div v-if="proposalResult" class="negotiation-proposal__success" role="status">
                    <span>{{ proposalResult.reference }} was sent to the seller.</span>
                    <a :href="proposalResult.url">Open conversation <i class="bi bi-arrow-up-right" aria-hidden="true" /></a>
                </div>
            </div>
            <section ref="messagesBody" class="negotiation-drawer__body" aria-label="Conversation history" @scroll.passive="trackMessageScroll">
                <div v-if="!conversation.messages?.length" class="negotiation-drawer__empty">
                    <span class="negotiation-drawer__empty-icon"><i class="bi bi-chat-square-text" aria-hidden="true" /></span>
                    <strong>Conversation started</strong>
                    <p>Send a message to discuss this coffee with the other participant.</p>
                </div>
                <article v-for="item in conversation.messages || []" :key="item.id" class="negotiation-message" :class="{ 'negotiation-message--mine': Number(item.sender_id) === Number(userId), 'negotiation-message--system': item.type === 'system' }" tabindex="0" @mouseenter="focusMessage(item)" @mouseleave="blurMessageOnPointer(item, $event)" @focusin="focusMessage(item)" @focusout="blurMessageOnFocus(item, $event)" @click="focusMessage(item)">
                    <template v-if="item.type === 'system'">
                        <span>{{ item.message }} <a v-if="item.offer_url" :href="item.offer_url">{{ item.offer_reference }}</a></span>
                        <time>{{ prettyDate(item.created_at) }}</time>
                    </template>
                    <template v-else>
                        <span class="negotiation-message__sender">{{ Number(item.sender_id) === Number(userId) ? 'You' : item.sender_name }}</span>
                        <p :class="{ 'negotiation-message__deleted': item.status === 'deleted' }">{{ item.status === 'deleted' ? (Number(item.sender_id) === Number(userId) ? 'You deleted this message.' : 'This message was deleted.') : item.message }}</p>
                        <time>{{ prettyDate(item.created_at) }}</time>
                        <button
                            v-if="item.can_delete && focusedMessageId === item.id"
                            type="button"
                            class="negotiation-message__delete"
                            :disabled="deletingMessageId === item.id"
                            :aria-label="deletingMessageId === item.id ? 'Deleting message' : 'Delete message'"
                            title="Delete message"
                            @click.stop="deleteMessage(item)"
                        >
                            {{ deletingMessageId === item.id ? '…' : '×' }}
                        </button>
                    </template>
                </article>
            </section>
            <p v-if="error" class="negotiation-drawer__error" role="status">{{ error }}</p>
            <footer class="negotiation-drawer__footer">
                <form class="negotiation-composer" @submit.prevent="sendMessage">
                    <el-input v-model="message" placeholder="Write a message…" maxlength="3000" @keyup.enter.exact.prevent="sendMessage" />
                    <el-button type="primary" native-type="submit" :disabled="!message.trim()" :loading="sending" aria-label="Send message"><i class="bi bi-send" aria-hidden="true" /></el-button>
                </form>
                <small class="negotiation-drawer__privacy"><i class="bi bi-lock" aria-hidden="true" /> Private conversation · no inventory is reserved by messaging</small>
            </footer>
        </template>
        <section v-else class="negotiation-inbox" aria-label="Recent conversations">
            <div class="negotiation-inbox__toolbar">
                <strong>Recent chats <span>{{ inbox.length }}</span></strong>
                <div class="negotiation-inbox__filters" role="group" aria-label="Filter conversations">
                    <button type="button" :class="{ 'is-active': inboxFilter === 'all' }" @click="inboxFilter = 'all'">All</button>
                    <button type="button" :class="{ 'is-active': inboxFilter === 'unread' }" @click="inboxFilter = 'unread'">Unread <span v-if="unreadTotal">{{ unreadTotal }}</span></button>
                </div>
            </div>
            <div v-if="inboxLoading && !inbox.length" class="negotiation-drawer__state">Loading conversations…</div>
            <p v-else-if="inboxError" class="negotiation-drawer__error" role="status">{{ inboxError }}</p>
            <div v-else-if="!filteredInbox.length" class="negotiation-drawer__empty">
                <span class="negotiation-drawer__empty-icon"><i class="bi bi-chat-square-text" aria-hidden="true" /></span>
                <strong>{{ inbox.length ? 'No unread conversations' : 'No conversations yet' }}</strong>
                <p>{{ inbox.length ? 'You are up to date with your trading messages.' : 'Express interest in an offer to start a private conversation with its seller.' }}</p>
            </div>
            <div v-else class="negotiation-inbox__list">
                <button v-for="item in filteredInbox" :key="item.id" type="button" class="negotiation-inbox__item" @click="openInboxConversation(item)">
                    <span class="negotiation-inbox__avatar"><i class="bi bi-person" aria-hidden="true" /></span>
                    <span class="negotiation-inbox__copy">
                        <span class="negotiation-inbox__top"><strong>{{ item.other_party?.name || 'Trading participant' }}</strong><time>{{ previewTime(item.last_message_at) }}</time></span>
                        <span class="negotiation-inbox__context">{{ item.context?.label }} · {{ item.context?.title }}</span>
                        <span class="negotiation-inbox__preview"><b v-if="Number(item.last_message?.sender_id) === Number(userId)">You: </b>{{ item.last_message?.message || 'Conversation started' }}</span>
                    </span>
                    <span v-if="item.unread_count" class="negotiation-inbox__badge">{{ item.unread_count > 9 ? '9+' : item.unread_count }}</span>
                </button>
            </div>
            <p v-if="error" class="negotiation-drawer__error" role="status">{{ error }}</p>
        </section>
    </aside>

    <button v-if="userId !== 'guest'" type="button" class="negotiation-fab" :class="{ 'negotiation-fab--open': isOpen }" :aria-expanded="isOpen" :aria-controls="isOpen ? 'negotiation-fab-chat' : undefined" :aria-label="isOpen ? 'Hide conversation' : 'Open conversation'" @click="toggleChat">
        <i :class="isOpen ? 'bi bi-x-lg' : 'bi bi-chat-dots'" aria-hidden="true" />
        <span>{{ isOpen ? 'Hide chat' : 'Open conversation' }}</span>
        <span v-if="unreadTotal && !isOpen" class="negotiation-fab__unread">{{ unreadTotal > 9 ? '9+' : unreadTotal }}</span>
    </button>
</template>

<style scoped>
.negotiation-fab__chat { position: fixed; z-index: 1100; right: 20px; bottom: 86px; display: flex; width: min(448px, calc(100vw - 40px)); height: min(660px, calc(100dvh - 118px)); min-height: 0; flex-direction: column; overflow: hidden; color: var(--dp-on-surface, #202522); background: var(--dp-surface-container-lowest, #fff); border: 1px solid var(--dp-outline-variant, #d8ddda); border-radius: 12px; box-shadow: 0 18px 48px rgb(20 28 24 / 18%); }
.negotiation-drawer__header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 13px 15px; border-bottom: 1px solid var(--dp-outline-variant, #d8ddda); }
.negotiation-drawer__back { display: inline-flex; flex: none; align-items: center; gap: 5px; padding: 7px 9px; color: var(--dp-on-surface, #202522); background: var(--dp-surface-container-low, #f2f4f2); border: 1px solid var(--dp-outline-variant, #d8ddda); border-radius: 7px; font: inherit; font-size: 11px; font-weight: 700; cursor: pointer; }
.negotiation-drawer__back:hover { background: var(--dp-surface-container-high, #e8ebe8); }
.negotiation-drawer__heading { display: flex; align-items: center; gap: 10px; min-width: 0; }
.negotiation-drawer__heading > div { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.negotiation-drawer__heading strong { overflow: hidden; font-size: 14px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.negotiation-drawer__heading small { overflow: hidden; max-width: 290px; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; text-overflow: ellipsis; white-space: nowrap; }
.negotiation-drawer__eyebrow { color: var(--dp-primary, #07533e); font-size: 10px; font-weight: 750; letter-spacing: .07em; text-transform: uppercase; }
.negotiation-drawer__icon { display: grid; width: 38px; height: 38px; flex: none; place-items: center; color: var(--dp-primary, #07533e); background: var(--dp-surface-container-low, #f2f4f2); border-radius: 10px; font-size: 16px; }
.negotiation-drawer__offer { display: flex; flex: 0 0 auto; flex-direction: column; gap: 5px; padding: 11px 15px; background: var(--dp-surface-container-low, #f5f6f5); border-bottom: 1px solid var(--dp-outline-variant, #d8ddda); }
.negotiation-drawer__offer-title { display: flex; align-items: center; gap: 7px; color: var(--dp-on-surface, #202522); font-size: 12px; font-weight: 700; text-decoration: none; }
.negotiation-drawer__offer-title i { color: var(--dp-primary, #07533e); }
.negotiation-drawer__offer-title span { color: var(--dp-on-surface-variant, #5c665f); font-family: var(--dp-font-mono, monospace); font-weight: 600; }
.negotiation-drawer__offer-meta { display: flex; flex-wrap: wrap; gap: 5px 12px; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; }
.negotiation-drawer__participants { display: flex; flex-wrap: wrap; gap: 4px 14px; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; }
.negotiation-drawer__participants span { display: inline-flex; flex-wrap: wrap; gap: 4px; }
.negotiation-drawer__participants b { color: var(--dp-on-surface, #202522); font-weight: 700; }
.negotiation-drawer__proposal { display: inline-flex; width: fit-content; align-items: center; gap: 5px; margin-top: 3px; padding: 4px 0; color: var(--dp-primary, #07533e); background: transparent; border: 0; font: inherit; font-size: 11px; font-weight: 700; cursor: pointer; }
.negotiation-drawer__proposal:hover, .negotiation-drawer__proposal:focus-visible { color: var(--dp-on-surface, #202522); text-decoration: underline; }
.negotiation-drawer__proposal:disabled { color: var(--dp-on-surface-variant, #5c665f); cursor: default; }
.negotiation-drawer__context-notice { margin: 4px 0 0; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; line-height: 1.4; }
.negotiation-proposal__success { display: flex; flex-wrap: wrap; align-items: center; gap: 5px 10px; color: var(--dp-on-surface-variant, #5c665f); font-size: 10px; }
.negotiation-proposal__success a { display: inline-flex; align-items: center; gap: 4px; color: var(--dp-primary, #07533e); font-weight: 700; text-decoration: none; }
.negotiation-proposal__success a:hover { text-decoration: underline; }
.negotiation-drawer__body { display: flex; height: 0; min-height: 0; flex: 1 1 auto; flex-direction: column; gap: 10px; overflow-x: hidden; overflow-y: scroll; overscroll-behavior: contain; padding: 14px; background: #fafbf9; scrollbar-gutter: stable; scrollbar-color: #68766d #e3e8e4; scrollbar-width: auto; -webkit-overflow-scrolling: touch; }
.negotiation-drawer__body::before { content: ''; flex: 1 0 0; }
.negotiation-drawer__body::-webkit-scrollbar { width: 13px; }
.negotiation-drawer__body::-webkit-scrollbar-track { background: #e3e8e4; border-left: 1px solid #d8ddda; }
.negotiation-drawer__body::-webkit-scrollbar-thumb { background: #68766d; border: 2px solid #e3e8e4; border-radius: 8px; }
.negotiation-drawer__body::-webkit-scrollbar-thumb:hover { background: #34483b; }
.negotiation-drawer__state { margin: auto; padding: 24px; color: var(--dp-on-surface-variant, #5c665f); font-size: 13px; text-align: center; }
.negotiation-drawer__empty { display: flex; max-width: 290px; flex-direction: column; align-items: center; gap: 7px; margin: auto; padding: 22px; color: var(--dp-on-surface-variant, #5c665f); text-align: center; }
.negotiation-drawer__empty-icon { display: grid; width: 42px; height: 42px; place-items: center; margin-bottom: 3px; color: var(--dp-primary, #07533e); background: #edf3ef; border-radius: 50%; font-size: 17px; }
.negotiation-drawer__empty strong { color: var(--dp-on-surface, #202522); font-size: 14px; }
.negotiation-drawer__empty p { margin: 0; font-size: 12px; line-height: 1.5; }
.negotiation-inbox { display: flex; min-height: 0; flex: 1; flex-direction: column; overflow: hidden; }
.negotiation-inbox__toolbar { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 13px; border-bottom: 1px solid var(--dp-outline-variant, #d8ddda); }
.negotiation-inbox__toolbar > strong { color: var(--dp-on-surface, #202522); font-size: 12px; }
.negotiation-inbox__toolbar > strong span { margin-left: 4px; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; font-weight: 600; }
.negotiation-inbox__filters { display: flex; align-items: center; gap: 4px; }
.negotiation-inbox__filters button { padding: 5px 9px; color: var(--dp-on-surface-variant, #5c665f); background: transparent; border: 0; border-radius: 6px; font: inherit; font-size: 11px; font-weight: 700; cursor: pointer; }
.negotiation-inbox__filters button.is-active { color: var(--dp-on-primary, #fff); background: var(--dp-primary, #07533e); }
.negotiation-inbox__filters button span { margin-left: 3px; }
.negotiation-inbox__list { min-height: 0; flex: 1; overflow-y: auto; }
.negotiation-inbox__item { display: flex; width: 100%; align-items: center; gap: 10px; padding: 12px 13px; color: var(--dp-on-surface, #202522); background: transparent; border: 0; border-bottom: 1px solid var(--dp-outline-variant, #d8ddda); text-align: left; cursor: pointer; }
.negotiation-inbox__item:hover, .negotiation-inbox__item:focus-visible { background: var(--dp-surface-container-low, #f5f6f5); outline: none; }
.negotiation-inbox__avatar { display: grid; width: 38px; height: 38px; flex: none; place-items: center; color: var(--dp-primary, #07533e); background: var(--dp-surface-container-low, #f2f4f2); border-radius: 50%; font-size: 16px; }
.negotiation-inbox__copy { display: flex; min-width: 0; flex: 1; flex-direction: column; gap: 3px; }
.negotiation-inbox__top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.negotiation-inbox__top strong { overflow: hidden; color: var(--dp-on-surface, #202522); font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
.negotiation-inbox__top time { flex: none; color: var(--dp-on-surface-variant, #5c665f); font-size: 10px; }
.negotiation-inbox__context { overflow: hidden; color: var(--dp-primary, #07533e); font-size: 10px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.negotiation-inbox__preview { display: block; overflow: hidden; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; line-height: 1.4; text-overflow: ellipsis; white-space: nowrap; }
.negotiation-inbox__preview b { color: var(--dp-on-surface, #202522); }
.negotiation-inbox__badge { display: grid; min-width: 19px; height: 19px; flex: none; place-items: center; padding: 0 5px; color: #fff; background: var(--dp-primary, #07533e); border-radius: 10px; font-size: 10px; font-weight: 700; }
.negotiation-message { max-width: 86%; flex: none; align-self: flex-start; padding: 9px 11px; background: #fff; border: 1px solid var(--dp-outline-variant, #d8ddda); border-radius: 10px 10px 10px 3px; }
.negotiation-message--mine { align-self: flex-end; background: #e9f2ed; border-color: #d4e4da; border-radius: 10px 10px 3px 10px; }
.negotiation-message--system { max-width: 100%; align-self: center; color: var(--dp-on-surface-variant, #5c665f); background: #f0f2f0; border: 0; border-radius: 7px; font-size: 11px; line-height: 1.45; text-align: center; }
.negotiation-message--system a { color: var(--dp-primary, #07533e); font-weight: 700; }
.negotiation-message p { margin: 4px 0 5px; font-size: 13px; line-height: 1.5; overflow-wrap: anywhere; white-space: pre-wrap; }
.negotiation-message__deleted { color: var(--dp-on-surface-variant, #5c665f); font-style: italic; }
.negotiation-message__sender, .negotiation-message time { display: block; color: var(--dp-on-surface-variant, #5c665f); font-size: 10px; }
.negotiation-message time { margin-top: 4px; text-align: right; }
.negotiation-message__delete { display: grid; width: 20px; height: 20px; place-items: center; margin: 2px 0 0 auto; padding: 0; border: 0; border-radius: 50%; color: var(--dp-on-surface-variant, #5c665f); background: transparent; font: inherit; font-size: 17px; line-height: 1; cursor: pointer; }
.negotiation-message__delete:hover:not(:disabled), .negotiation-message__delete:focus-visible { color: #fff; background: #a52822; outline: none; }
.negotiation-message__delete:disabled { cursor: wait; }
.negotiation-drawer__error { margin: 0; padding: 8px 13px; color: #922f21; background: #fff3f1; font-size: 12px; line-height: 1.45; }
.negotiation-drawer__footer { display: flex; flex-direction: column; gap: 8px; padding: 11px 13px 10px; background: var(--dp-surface-container-lowest, #fff); border-top: 1px solid var(--dp-outline-variant, #d8ddda); }
.negotiation-composer { display: flex; gap: 7px; }
.negotiation-composer :deep(.el-input) { flex: 1; }
.negotiation-drawer__privacy { color: var(--dp-on-surface-variant, #5c665f); font-size: 10px; }
.negotiation-drawer__privacy i { margin-right: 4px; color: var(--dp-primary, #07533e); }
.negotiation-fab { position: fixed; z-index: 1101; right: 20px; bottom: 20px; display: inline-flex; min-height: 54px; align-items: center; justify-content: center; gap: 9px; padding: 0 18px; color: var(--dp-on-primary, #fff); background: var(--dp-primary, #07533e); border: 0; border-radius: 28px; box-shadow: 0 6px 20px rgb(0 0 0 / 18%); font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
.negotiation-fab:hover { filter: brightness(.94); }
.negotiation-fab:focus-visible { outline: 3px solid var(--dp-on-surface, #202522); outline-offset: 3px; }
.negotiation-fab--open { background: var(--dp-on-surface, #202522); }
.negotiation-fab__unread { display: grid; min-width: 19px; height: 19px; place-items: center; padding: 0 4px; color: var(--dp-on-surface, #202522); background: #fff; border-radius: 10px; font-size: 10px; }
@media (max-width: 600px) { .negotiation-fab__chat { right: 8px; bottom: 76px; width: calc(100vw - 16px); height: min(650px, calc(100dvh - 96px)); border-radius: 10px; } .negotiation-drawer__heading small { max-width: 220px; } .negotiation-fab { right: 12px; bottom: 12px; } }
</style>

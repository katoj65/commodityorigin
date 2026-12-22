<script setup>
import axios from 'axios';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    offerId: { type: [Number, String], default: null },
    contextType: { type: String, default: null },
    contextId: { type: [Number, String], default: null },
    conversationId: { type: [Number, String], default: null },
    initiallyOpen: { type: Boolean, default: false },
});

const emit = defineEmits(['opened', 'closed', 'minimised', 'restored', 'conversation-created', 'message-updated']);
const page = usePage();
const userId = computed(() => page.props.auth?.user?.id ?? 'guest');
const stateKey = computed(() => `bean-origin-conversation-${userId.value}`);
const conversation = ref(null);
const isOpen = ref(false);
const isMinimised = ref(false);
const loading = ref(false);
const sending = ref(false);
const deletingMessageId = ref(null);
const message = ref('');
const focusedMessageId = ref(null);
const error = ref('');
let refreshTimer = null;
let conversationFetchSequence = 0;
let conversationOpenSequence = 0;
let latestInterestRequestSequence = 0;

const isBuyer = computed(() => Number(conversation.value?.buyer?.id) === Number(userId.value));
const otherParty = computed(() => isBuyer.value ? conversation.value?.seller : conversation.value?.buyer);

function saveState() {
    if (!conversation.value?.id) return;
    try {
        sessionStorage.setItem(stateKey.value, JSON.stringify({ id: conversation.value.id, open: isOpen.value, minimised: isMinimised.value }));
    } catch {
        // Conversation persistence still lives on the server when browser storage is unavailable.
    }
}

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
            sessionStorage.removeItem(stateKey.value);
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
            sessionStorage.removeItem(stateKey.value);
        }
        return false;
    } finally {
        if (fetchSequence === conversationFetchSequence && Number(conversation.value?.id) === requestedConversationId) loading.value = false;
    }
}

async function openConversation(id, offerId = null) {
    if (!id && !offerId) return;
    const openSequence = ++conversationOpenSequence;
    error.value = '';
    if (id) {
        conversation.value = { id };
        isOpen.value = true;
        isMinimised.value = false;
        saveState();
        await fetchConversation(id, true, offerId);
        if (openSequence !== conversationOpenSequence || Number(conversation.value?.id) !== Number(id)) return;
        emit('opened', conversation.value);
        return;
    }

    loading.value = true;
    try {
        const { data } = await axios.post(route('offers.express-interest', offerId));
        if (openSequence !== conversationOpenSequence) return;
        conversation.value = data.conversation;
        isOpen.value = true;
        isMinimised.value = false;
        saveState();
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
    let state = null;
    try { state = JSON.parse(sessionStorage.getItem(stateKey.value) || 'null'); } catch { sessionStorage.removeItem(stateKey.value); }
    const id = props.conversationId || state?.id;
    if (!id) return;
    isOpen.value = props.initiallyOpen || Boolean(state?.open);
    isMinimised.value = !isOpen.value && Boolean(state?.minimised);
    fetchConversation(id, isOpen.value);
}

function closeDrawer() {
    isOpen.value = false;
    isMinimised.value = false;
    saveState();
    emit('closed', conversation.value);
}

function minimiseDrawer() {
    isOpen.value = false;
    isMinimised.value = true;
    saveState();
    emit('minimised', conversation.value);
}

function restoreDrawer() {
    isOpen.value = true;
    isMinimised.value = false;
    saveState();
    fetchConversation(conversation.value?.id, true);
    emit('restored', conversation.value);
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

onMounted(() => {
    window.addEventListener('bean-origin:open-negotiation', openFromEvent);
    restoreSavedState();
    refreshTimer = window.setInterval(() => {
        if ((isOpen.value || isMinimised.value) && conversation.value?.id && !sending.value) fetchConversation(conversation.value.id);
    }, 8000);
});

onBeforeUnmount(() => {
    window.removeEventListener('bean-origin:open-negotiation', openFromEvent);
    if (refreshTimer) window.clearInterval(refreshTimer);
});
</script>

<template>
    <aside v-if="conversation && isOpen" class="negotiation-drawer" aria-label="Private trading conversation" aria-live="polite">
        <header class="negotiation-drawer__header">
            <div class="negotiation-drawer__heading">
                <span class="negotiation-drawer__icon"><i class="bi bi-chat-dots" aria-hidden="true" /></span>
                <div>
                    <span class="negotiation-drawer__eyebrow">Private trading conversation</span>
                    <strong>{{ otherParty?.business_name || otherParty?.name || 'Trading participant' }}</strong>
                    <small>{{ conversation.context?.label }} · {{ conversation.context?.title }}</small>
                </div>
            </div>
            <div class="negotiation-drawer__tools">
                <button type="button" aria-label="Minimise conversation" title="Minimise" @click="minimiseDrawer"><i class="bi bi-dash-lg" aria-hidden="true" /></button>
                <button type="button" aria-label="Close conversation" title="Close" @click="closeDrawer"><i class="bi bi-x-lg" aria-hidden="true" /></button>
            </div>
        </header>

        <div v-if="loading" class="negotiation-drawer__state">Loading conversation…</div>
        <template v-else>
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
            </div>
            <section class="negotiation-drawer__body" aria-label="Conversation history">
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
    </aside>

    <button v-if="conversation && !isOpen" type="button" class="negotiation-launcher" @click="restoreDrawer">
        <i class="bi bi-chat-dots" aria-hidden="true" />
        <span>{{ isMinimised ? 'Restore conversation' : 'Open conversation' }}</span>
        <span v-if="conversation.unread_count" class="negotiation-launcher__unread">{{ conversation.unread_count > 9 ? '9+' : conversation.unread_count }}</span>
    </button>
    <div v-else-if="error && !conversation" class="negotiation-toast" role="status">{{ error }}</div>
</template>

<style scoped>
.negotiation-drawer { position: fixed; z-index: 1100; top: 76px; right: 18px; bottom: 18px; display: flex; width: min(448px, calc(100vw - 36px)); flex-direction: column; overflow: hidden; color: var(--dp-on-surface, #202522); background: var(--dp-surface-container-lowest, #fff); border: 1px solid var(--dp-outline-variant, #d8ddda); border-radius: 12px; box-shadow: 0 18px 48px rgb(20 28 24 / 18%); }
.negotiation-drawer__header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 13px 15px; border-bottom: 1px solid var(--dp-outline-variant, #d8ddda); }
.negotiation-drawer__heading { display: flex; align-items: center; gap: 10px; min-width: 0; }
.negotiation-drawer__heading > div { display: flex; min-width: 0; flex-direction: column; gap: 2px; }
.negotiation-drawer__heading strong { overflow: hidden; font-size: 14px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.negotiation-drawer__heading small { overflow: hidden; max-width: 290px; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; text-overflow: ellipsis; white-space: nowrap; }
.negotiation-drawer__eyebrow { color: var(--dp-primary, #07533e); font-size: 10px; font-weight: 750; letter-spacing: .07em; text-transform: uppercase; }
.negotiation-drawer__icon { display: grid; width: 38px; height: 38px; flex: none; place-items: center; color: var(--dp-primary, #07533e); background: var(--dp-surface-container-low, #f2f4f2); border-radius: 10px; font-size: 16px; }
.negotiation-drawer__tools { display: flex; flex: none; gap: 3px; }
.negotiation-drawer__tools button { padding: 8px; color: inherit; background: transparent; border: 0; border-radius: 7px; cursor: pointer; }
.negotiation-drawer__tools button:hover { background: var(--dp-surface-container-low, #f2f4f2); }
.negotiation-drawer__offer { display: flex; flex-direction: column; gap: 5px; padding: 11px 15px; background: var(--dp-surface-container-low, #f5f6f5); border-bottom: 1px solid var(--dp-outline-variant, #d8ddda); }
.negotiation-drawer__offer-title { display: flex; align-items: center; gap: 7px; color: var(--dp-on-surface, #202522); font-size: 12px; font-weight: 700; text-decoration: none; }
.negotiation-drawer__offer-title i { color: var(--dp-primary, #07533e); }
.negotiation-drawer__offer-title span { color: var(--dp-on-surface-variant, #5c665f); font-family: var(--dp-font-mono, monospace); font-weight: 600; }
.negotiation-drawer__offer-meta { display: flex; flex-wrap: wrap; gap: 5px 12px; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; }
.negotiation-drawer__participants { display: flex; flex-wrap: wrap; gap: 4px 14px; color: var(--dp-on-surface-variant, #5c665f); font-size: 11px; }
.negotiation-drawer__participants span { display: inline-flex; flex-wrap: wrap; gap: 4px; }
.negotiation-drawer__participants b { color: var(--dp-on-surface, #202522); font-weight: 700; }
.negotiation-drawer__body { display: flex; flex: 1; flex-direction: column; gap: 10px; overflow-y: auto; padding: 14px; background: #fafbf9; }
.negotiation-drawer__state { margin: auto; padding: 24px; color: var(--dp-on-surface-variant, #5c665f); font-size: 13px; text-align: center; }
.negotiation-drawer__empty { display: flex; max-width: 290px; flex-direction: column; align-items: center; gap: 7px; margin: auto; padding: 22px; color: var(--dp-on-surface-variant, #5c665f); text-align: center; }
.negotiation-drawer__empty-icon { display: grid; width: 42px; height: 42px; place-items: center; margin-bottom: 3px; color: var(--dp-primary, #07533e); background: #edf3ef; border-radius: 50%; font-size: 17px; }
.negotiation-drawer__empty strong { color: var(--dp-on-surface, #202522); font-size: 14px; }
.negotiation-drawer__empty p { margin: 0; font-size: 12px; line-height: 1.5; }
.negotiation-message { max-width: 86%; align-self: flex-start; padding: 9px 11px; background: #fff; border: 1px solid var(--dp-outline-variant, #d8ddda); border-radius: 10px 10px 10px 3px; }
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
.negotiation-launcher { position: fixed; z-index: 1099; right: 20px; bottom: 20px; display: flex; align-items: center; gap: 8px; padding: 11px 15px; color: #fff; background: var(--dp-primary, #07533e); border: 0; border-radius: 24px; box-shadow: 0 6px 20px rgb(0 0 0 / 18%); font-weight: 650; cursor: pointer; }
.negotiation-launcher__unread { display: grid; min-width: 19px; height: 19px; place-items: center; padding: 0 4px; color: #111; background: #fff; border-radius: 10px; font-size: 10px; }
.negotiation-toast { position: fixed; z-index: 1101; right: 20px; bottom: 20px; max-width: 360px; padding: 12px 16px; color: #922f21; background: #fff3f1; border: 1px solid #f0c7c0; border-radius: 8px; box-shadow: 0 6px 20px rgb(0 0 0 / 12%); font-size: 13px; }
@media (max-width: 600px) { .negotiation-drawer { top: 62px; right: 8px; bottom: 8px; width: calc(100vw - 16px); border-radius: 10px; } .negotiation-drawer__heading small { max-width: 220px; } .negotiation-launcher { right: 12px; bottom: 12px; } }
</style>

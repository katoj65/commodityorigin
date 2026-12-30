<script setup>
import { computed, nextTick, ref } from 'vue';
import MainLayout from '@/Layouts/MainLayout.vue';

const promptInput = ref('');
const cartCount = ref(1);
const cartDrawerOpen = ref(false);
const compareModalOpen = ref(false);
const toastMessage = ref('');
const chatScrollRef = ref(null);
let toastTimer = null;

const lots = ref([
    {
        id: 'LOT-UG-AR-014',
        title: 'Bugisu Mt. Elgon Washed Arabica AA',
        listingRef: 'MKT-2026-081',
        pricePerKg: 4.45,
        cifEstimate: 4.67,
        basis: 'FOB Mombasa',
        origin: 'Bugisu, Mt. Elgon',
        process: 'Fully Washed, Sun-Dried',
        grade: 'Arabica AA · Screen 18',
        cupping: '86.5 SCA',
        moistureCrop: '10.8% · 2026 Main Crop',
        volumeKg: 12000,
        inCart: true,
    },
    {
        id: 'LOT-UG-AR-019',
        title: 'Sipi Falls High-Altitude Washed AA',
        listingRef: 'MKT-2026-084',
        pricePerKg: 4.68,
        cifEstimate: 4.9,
        basis: 'FOB Mombasa',
        origin: 'Sipi Falls, Kapchorwa',
        process: 'Fully Washed, Sun-Dried',
        grade: 'Arabica AA · Screen 18',
        cupping: '87.2 SCA',
        moistureCrop: '10.6% · 2026 Main Crop',
        volumeKg: 15000,
        inCart: false,
    },
    {
        id: 'LOT-UG-AR-022',
        title: 'Rwenzori Slopes Washed Arabica AA',
        listingRef: 'MKT-2026-089',
        pricePerKg: 4.3,
        cifEstimate: 4.54,
        basis: 'FOB Mombasa',
        origin: 'Rwenzori Mountains',
        process: 'Fully Washed, Sun-Dried',
        grade: 'Arabica AA · Screen 17/18',
        cupping: '85.4 SCA',
        moistureCrop: '11.0% · 2026 Main Crop',
        volumeKg: 10800,
        inCart: false,
    },
]);

const messages = ref([
    {
        id: 'm1',
        role: 'user',
        text: 'Looking for 10–15 MT of washed Ugandan Arabica AA, cupping score 85+, EUDR compliant, FOB Mombasa or CIF Jebel Ali, ready for October shipment.',
    },
    {
        id: 'm2',
        role: 'assistant',
        intro:
            'Great news — I found 3 verified, export-ready Ugandan Arabica AA lots that match your 10–15 MT October shipment criteria. All three are EUDR-compliant and score above 85 SCA:',
        showLots: true,
        outro:
            'Sipi Falls offers the highest cupping score (87.2 SCA), while Bugisu gives you strong balanced value at $4.45/kg. Would you like me to compare them side by side or estimate CIF Jebel Ali freight?',
    },
    {
        id: 'm3',
        role: 'user',
        text: 'Can you compare Bugisu and Sipi Falls for a 12 MT October shipment to Jebel Ali?',
    },
    {
        id: 'm4',
        role: 'assistant',
        intro:
            'Here is how Bugisu Mt. Elgon and Sipi Falls stack up for a 12 MT October shipment to Jebel Ali:',
        bullets: [
            {
                label: 'Landed Cost Estimate (CIF Jebel Ali):',
                text: 'Bugisu comes in around $4.67/kg (~$56,040 total), while Sipi Falls is roughly $4.90/kg (~$58,800 total) including ocean freight and insurance from Mombasa.',
            },
            {
                label: 'Cupping Profile:',
                text: 'Bugisu (86.5 SCA) delivers a classic, balanced chocolate-and-citrus cup suited for broad specialty blends; Sipi Falls (87.2 SCA) brings brighter floral acidity and higher sweetness for single-origin programs.',
            },
            {
                label: 'Transit Readiness:',
                text: 'Both lots are milled, EUDR-verified, and ready for October stuffing in Mombasa—Bugisu matches your 12,000 kg volume exactly, whereas Sipi Falls (15,000 kg) leaves 3 MT buffer.',
            },
        ],
        outro:
            'Since Bugisu is already in your cart, I can lock in a CIF Jebel Ali quote or add Sipi Falls for a split-lot sample request.',
        suggestions: [
            'Compare these 3 lots',
            'Calculate CIF Jebel Ali freight',
            'Request cupping samples',
        ],
    },
]);

const cartLots = computed(() => lots.value.filter((lot) => lot.inCart));

const cartSubtotalUsd = computed(() =>
    cartLots.value.reduce((sum, lot) => sum + lot.volumeKg * lot.pricePerKg, 0),
);

function formatNumber(val) {
    return new Intl.NumberFormat('en-US').format(val);
}

function formatUsd(val) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(val);
}

function notify(msg) {
    toastMessage.value = msg;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastMessage.value = '';
    }, 2800);
}

function toggleCart(lot) {
    lot.inCart = !lot.inCart;
    cartCount.value = lots.value.filter((item) => item.inCart).length;
    notify(
        lot.inCart
            ? `${lot.id} added to sourcing cart.`
            : `${lot.id} removed from sourcing cart.`,
    );
}

function fillPrompt(text) {
    promptInput.value = text;
}

function scrollToBottom() {
    nextTick(() => {
        if (chatScrollRef.value) {
            chatScrollRef.value.scrollTop = chatScrollRef.value.scrollHeight;
        }
    });
}

function startNewChat() {
    messages.value = [
        {
            id: `welcome-${Date.now()}`,
            role: 'assistant',
            intro:
                'Started a fresh sourcing session. Share target origin, grade, EUDR requirement, volume (MT), or Incoterm and I will match verified lots.',
            suggestions: [
                '10–15 MT Washed Arabica AA · FOB Mombasa',
                'Fine Robusta Screen 18 · CIF Jebel Ali',
                'Check EUDR polygon readiness',
            ],
        },
    ];
    notify('New sourcing chat started.');
}

function sendPrompt() {
    const text = promptInput.value.trim();
    if (!text) return;

    messages.value.push({
        id: `u-${Date.now()}`,
        role: 'user',
        text,
    });

    const lower = text.toLowerCase();
    let reply;

    if (lower.includes('compare')) {
        reply = {
            id: `a-${Date.now() + 1}`,
            role: 'assistant',
            intro: 'Side-by-side comparison across the 3 EUDR-verified lots (12 MT basis for Jebel Ali):',
            bullets: [
                {
                    label: 'Bugisu AA (LOT-UG-AR-014):',
                    text: '$4.45/kg FOB · ~$4.67/kg CIF est. · 86.5 SCA · 12,000 kg exact match.',
                },
                {
                    label: 'Sipi Falls AA (LOT-UG-AR-019):',
                    text: '$4.68/kg FOB · ~$4.90/kg CIF est. · 87.2 SCA · 15,000 kg (+3 MT buffer).',
                },
                {
                    label: 'Rwenzori AA (LOT-UG-AR-022):',
                    text: '$4.30/kg FOB · ~$4.54/kg CIF est. · 85.4 SCA · 10,800 kg (requires 1.2 MT top-up).',
                },
            ],
            suggestions: ['Calculate CIF Jebel Ali freight', 'Request cupping samples'],
        };
    } else if (lower.includes('freight') || lower.includes('cif')) {
        reply = {
            id: `a-${Date.now() + 1}`,
            role: 'assistant',
            intro: 'Estimated 20ft FCL ocean freight + marine insurance from Mombasa to Jebel Ali is ~$0.22–$0.24/kg for 12 MT.',
            bullets: [
                { label: 'Bugisu Landed Estimate:', text: '~$56,040 CIF Jebel Ali.' },
                { label: 'Sipi Falls Landed Estimate:', text: '~$58,800 CIF Jebel Ali.' },
            ],
            suggestions: ['Compare these 3 lots', 'Request cupping samples'],
        };
    } else {
        reply = {
            id: `a-${Date.now() + 1}`,
            role: 'assistant',
            intro: `Logged "${text}" against live EUDR-verified Uganda inventory. Both Bugisu (LOT-UG-AR-014) and Sipi Falls (LOT-UG-AR-019) qualify for 300g DHL pre-shipment sample dispatch.`,
            suggestions: ['Compare these 3 lots', 'Calculate CIF Jebel Ali freight'],
        };
    }

    messages.value.push(reply);
    promptInput.value = '';
    scrollToBottom();
}
</script>

<template>
    <MainLayout title="AI Coffee Sourcing Chat — Bean Origin">
        <div class="sc-page dp-terminal-theme">
            <!-- Page Header -->
            <header class="sc-header">
                <div class="sc-stack-xs">
                    <nav aria-label="Breadcrumb" class="sc-breadcrumb">
                        <span>AI Agents</span>
                        <span class="material-symbols-outlined">chevron_right</span>
                        <strong>Sourcing Assistant</strong>
                    </nav>
                    <h1 class="sc-title">AI Coffee Sourcing Chat</h1>
                </div>

                <div class="sc-header__actions">
                    <button
                        type="button"
                        class="sc-btn sc-btn--secondary"
                        @click="cartDrawerOpen = true"
                    >
                        <span class="material-symbols-outlined sc-primary">shopping_bag</span>
                        <span>Cart</span>
                        <span class="sc-count-pill">{{ cartCount }}</span>
                    </button>

                    <button
                        type="button"
                        class="sc-btn sc-btn--primary"
                        @click="startNewChat"
                    >
                        <span class="material-symbols-outlined">add</span>
                        <span>New Chat</span>
                    </button>
                </div>
            </header>

            <!-- Conversational Thread -->
            <section class="sc-thread-shell" aria-label="Sourcing chat conversation">
                <div ref="chatScrollRef" class="sc-thread">
                    <template v-for="msg in messages" :key="msg.id">
                        <!-- User Bubble -->
                        <div v-if="msg.role === 'user'" class="sc-msg-row is-user">
                            <div class="sc-user-bubble">{{ msg.text }}</div>
                        </div>

                        <!-- Assistant Turn -->
                        <div v-else class="sc-msg-row is-assistant">
                            <div class="sc-bot-avatar" aria-hidden="true">
                                <span class="material-symbols-outlined is-filled">smart_toy</span>
                            </div>

                            <div class="sc-bot-body">
                                <div class="sc-bot-meta">
                                    <strong class="sc-bot-name">Bean Origin AI</strong>
                                    <span class="sc-badge">Sourcing Agent</span>
                                </div>

                                <p v-if="msg.intro" class="sc-prose">{{ msg.intro }}</p>

                                <!-- Verified Lot Cards -->
                                <div v-if="msg.showLots" class="sc-lots">
                                    <article
                                        v-for="lot in lots"
                                        :key="lot.id"
                                        class="sc-lot-card"
                                    >
                                        <div class="sc-lot-card__head">
                                            <div class="sc-lot-title-wrap">
                                                <h2 class="sc-lot-title">{{ lot.title }}</h2>
                                                <span class="sc-badge">
                                                    <span class="material-symbols-outlined sc-badge__icon">verified</span>
                                                    EUDR Verified
                                                </span>
                                            </div>
                                            <div class="sc-lot-price">
                                                <strong>${{ lot.pricePerKg.toFixed(2) }}/kg</strong>
                                                <span>{{ lot.basis }}</span>
                                            </div>
                                        </div>

                                        <dl class="sc-lot-specs">
                                            <div>
                                                <dt>Origin / Region</dt>
                                                <dd>{{ lot.origin }}</dd>
                                            </div>
                                            <div>
                                                <dt>Processing</dt>
                                                <dd>{{ lot.process }}</dd>
                                            </div>
                                            <div>
                                                <dt>Grade / Screen</dt>
                                                <dd>{{ lot.grade }}</dd>
                                            </div>
                                            <div>
                                                <dt>Cupping Score</dt>
                                                <dd class="sc-primary">{{ lot.cupping }}</dd>
                                            </div>
                                            <div>
                                                <dt>Moisture &amp; Crop</dt>
                                                <dd>{{ lot.moistureCrop }}</dd>
                                            </div>
                                            <div>
                                                <dt>Available Volume</dt>
                                                <dd class="sc-mono">{{ formatNumber(lot.volumeKg) }} kg</dd>
                                            </div>
                                            <div class="is-span-2">
                                                <dt>Lot &amp; Listing Ref</dt>
                                                <dd class="sc-mono">{{ lot.id }} · {{ lot.listingRef }}</dd>
                                            </div>
                                        </dl>

                                        <div class="sc-lot-card__actions">
                                            <button
                                                type="button"
                                                class="sc-btn sc-btn--secondary sc-btn--sm"
                                                @click="compareModalOpen = true"
                                            >
                                                Compare
                                            </button>
                                            <button
                                                type="button"
                                                class="sc-btn sc-btn--sm"
                                                :class="lot.inCart ? 'sc-btn--added' : 'sc-btn--primary'"
                                                @click="toggleCart(lot)"
                                            >
                                                {{ lot.inCart ? 'Added to Cart ✓' : 'Add to Cart' }}
                                            </button>
                                        </div>
                                    </article>
                                </div>

                                <!-- Bulleted Comparison -->
                                <ul v-if="msg.bullets?.length" class="sc-bullets">
                                    <li v-for="(bullet, idx) in msg.bullets" :key="idx">
                                        <strong>{{ bullet.label }}</strong> {{ bullet.text }}
                                    </li>
                                </ul>

                                <p v-if="msg.outro" class="sc-prose">{{ msg.outro }}</p>

                                <!-- Quick Prompt Chips -->
                                <div v-if="msg.suggestions?.length" class="sc-chips">
                                    <button
                                        v-for="chip in msg.suggestions"
                                        :key="chip"
                                        type="button"
                                        class="sc-chip"
                                        @click="fillPrompt(chip)"
                                    >
                                        {{ chip }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Composer -->
                <form class="sc-composer" @submit.prevent="sendPrompt">
                    <input
                        v-model="promptInput"
                        type="text"
                        class="sc-composer__input"
                        placeholder="Ask Bean Origin AI to find coffee lots, compare prices, or check EUDR compliance..."
                    />
                    <button type="submit" class="sc-btn sc-btn--primary sc-composer__send">
                        <span>Send</span>
                        <span class="material-symbols-outlined">send</span>
                    </button>
                </form>
            </section>

            <!-- Cart Drawer -->
            <div
                v-if="cartDrawerOpen"
                class="sc-backdrop"
                role="dialog"
                aria-modal="true"
                aria-label="Sourcing cart"
                @click.self="cartDrawerOpen = false"
            >
                <aside class="sc-drawer">
                    <div class="sc-drawer__head">
                        <div>
                            <h2 class="sc-drawer__title">Sourcing Cart</h2>
                            <p class="sc-muted-xs">{{ cartCount }} verified lot(s) selected</p>
                        </div>
                        <button
                            type="button"
                            class="sc-icon-btn"
                            aria-label="Close cart"
                            @click="cartDrawerOpen = false"
                        >
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>

                    <div class="sc-drawer__body">
                        <p v-if="!cartLots.length" class="sc-muted-sm">
                            No lots in cart yet. Add a lot from the sourcing thread to request a quote.
                        </p>
                        <div v-for="lot in cartLots" :key="lot.id" class="sc-cart-item">
                            <div class="sc-cart-item__top">
                                <strong>{{ lot.title }}</strong>
                                <button
                                    type="button"
                                    class="sc-link-btn"
                                    @click="toggleCart(lot)"
                                >
                                    Remove
                                </button>
                            </div>
                            <div class="sc-cart-item__meta">
                                <span class="sc-mono">{{ lot.id }}</span>
                                <span class="sc-mono">{{ formatNumber(lot.volumeKg) }} kg</span>
                                <strong class="sc-primary sc-mono">
                                    {{ formatUsd(lot.volumeKg * lot.pricePerKg) }}
                                </strong>
                            </div>
                        </div>
                    </div>

                    <div class="sc-drawer__foot">
                        <div class="sc-drawer__total">
                            <span>Indicative FOB Subtotal</span>
                            <strong class="sc-mono sc-primary">{{ formatUsd(cartSubtotalUsd) }}</strong>
                        </div>
                        <button
                            type="button"
                            class="sc-btn sc-btn--primary sc-btn--block"
                            @click="cartDrawerOpen = false; notify('Quote request queued for selected lots.')"
                        >
                            Request Offer / Quote
                        </button>
                    </div>
                </aside>
            </div>

            <!-- Comparison Modal -->
            <div
                v-if="compareModalOpen"
                class="sc-backdrop"
                role="dialog"
                aria-modal="true"
                aria-label="Lot comparison"
                @click.self="compareModalOpen = false"
            >
                <div class="sc-modal">
                    <div class="sc-drawer__head">
                        <h2 class="sc-drawer__title">Verified Lot Comparison</h2>
                        <button
                            type="button"
                            class="sc-icon-btn"
                            aria-label="Close comparison"
                            @click="compareModalOpen = false"
                        >
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <div class="sc-table-wrap">
                        <table class="sc-table">
                            <thead>
                                <tr>
                                    <th>Lot</th>
                                    <th>Region</th>
                                    <th>Cupping</th>
                                    <th>Volume</th>
                                    <th>FOB Price</th>
                                    <th>CIF Jebel Ali Est.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="lot in lots" :key="lot.id">
                                    <td class="sc-mono is-strong">{{ lot.id }}</td>
                                    <td>{{ lot.origin }}</td>
                                    <td class="sc-primary is-semibold">{{ lot.cupping }}</td>
                                    <td class="sc-mono">{{ formatNumber(lot.volumeKg) }} kg</td>
                                    <td class="sc-mono">${{ lot.pricePerKg.toFixed(2) }}/kg</td>
                                    <td class="sc-mono is-bold">${{ lot.cifEstimate.toFixed(2) }}/kg</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Toast -->
            <Transition name="sc-toast">
                <div v-if="toastMessage" class="sc-toast" role="status" aria-live="polite">
                    <span class="material-symbols-outlined sc-toast__icon">check_circle</span>
                    <span>{{ toastMessage }}</span>
                </div>
            </Transition>
        </div>
    </MainLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap');

.dp-terminal-theme {
    --dp-primary: #004532;
    --dp-primary-container: #065f46;
    --dp-primary-fixed: #a6f2d1;
    --dp-on-primary: #ffffff;
    --dp-on-primary-fixed: #002116;
    --dp-secondary: #725a42;
    --dp-surface: #f7f9fb;
    --dp-surface-container-lowest: #ffffff;
    --dp-surface-container-low: #f2f4f6;
    --dp-surface-container: #eceef0;
    --dp-surface-container-high: #e6e8ea;
    --dp-inverse-surface: #2d3133;
    --dp-inverse-on-surface: #eff1f3;
    --dp-on-surface: #191c1e;
    --dp-on-surface-variant: #3f4944;
    --dp-outline: #57615b;
    --dp-outline-variant: #bec9c2;

    --card-border: color-mix(in srgb, var(--dp-outline-variant) 55%, transparent);
    --radius-card: 0.75rem;
    --radius-control: 0.5rem;
    --dp-font-sans: 'Manrope', sans-serif;
    --dp-font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', monospace;
}

.material-symbols-outlined {
    font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
    font-size: 18px;
    line-height: 1;
}
.material-symbols-outlined.is-filled {
    font-variation-settings: 'FILL' 1, 'wght' 500, 'GRAD' 0, 'opsz' 20;
}

.sc-page {
    font-family: var(--dp-font-sans);
    display: flex;
    flex-direction: column;
    gap: 18px;
    color: var(--dp-on-surface);
    font-variant-numeric: tabular-nums;
}

.sc-header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}
.sc-stack-xs { display: flex; flex-direction: column; gap: 4px; }
.sc-breadcrumb {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 0.75rem;
    font-weight: 500;
    color: var(--dp-on-surface-variant);
}
.sc-breadcrumb strong { color: var(--dp-primary); font-weight: 700; }
.sc-breadcrumb .material-symbols-outlined { font-size: 14px; }
.sc-title {
    margin: 0;
    font-size: 1.75rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    line-height: 1.15;
}
.sc-header__actions { display: flex; align-items: center; gap: 10px; }

.sc-count-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    border-radius: 9999px;
    font-size: 0.72rem;
    font-weight: 700;
    background: var(--dp-primary-container);
    color: var(--dp-on-primary);
}

.sc-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 15px;
    border-radius: var(--radius-control);
    font-family: var(--dp-font-sans);
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 150ms ease, transform 120ms ease;
}
.sc-btn:active { transform: scale(0.97); }
.sc-btn--sm { padding: 7px 13px; font-size: 0.76rem; }
.sc-btn--block { width: 100%; justify-content: center; }
.sc-btn--secondary {
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface);
    border: 1px solid var(--card-border);
}
.sc-btn--secondary:hover { background: var(--dp-surface-container-high); }
.sc-btn--primary {
    background: var(--dp-primary-container);
    color: var(--dp-on-primary);
    border: 1px solid var(--dp-primary-container);
}
.sc-btn--primary:hover { background: var(--dp-primary); }
.sc-btn--added {
    background: var(--dp-surface-container-low);
    color: var(--dp-primary);
    font-weight: 700;
    border: 1px solid color-mix(in srgb, var(--dp-primary-container) 45%, transparent);
}

/* Thread */
.sc-thread-shell {
    display: flex;
    flex-direction: column;
    gap: 16px;
    width: 100%;
    max-width: 820px;
    margin: 0 auto;
}
.sc-thread {
    display: flex;
    flex-direction: column;
    gap: 22px;
    max-height: 68vh;
    overflow-y: auto;
    padding-right: 4px;
}

.sc-msg-row { display: flex; gap: 14px; }
.sc-msg-row.is-user { justify-content: flex-end; }
.sc-user-bubble {
    max-width: 640px;
    background: var(--dp-surface);
    color: var(--dp-on-surface);
    border-radius: 16px 16px 4px 16px;
    padding: 14px 18px;
    font-size: 0.92rem;
    line-height: 1.55;
}

.sc-bot-avatar {
    width: 36px;
    height: 36px;
    border-radius: 12px;
    background: var(--dp-primary-container);
    color: var(--dp-on-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 2px;
}
.sc-bot-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 12px; }
.sc-bot-meta { display: flex; align-items: center; gap: 8px; }
.sc-bot-name { font-size: 0.88rem; font-weight: 700; }
.sc-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 9px;
    border-radius: 9999px;
    font-size: 0.68rem;
    font-weight: 700;
    background: var(--dp-primary-fixed);
    color: var(--dp-on-primary-fixed);
}
.sc-badge__icon { font-size: 13px; }

.sc-prose { margin: 0; font-size: 0.92rem; line-height: 1.6; }
.sc-bullets {
    margin: 0;
    padding-left: 20px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 0.9rem;
    line-height: 1.55;
}

/* Lot Cards */
.sc-lots { display: flex; flex-direction: column; gap: 12px; }
.sc-lot-card {
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--card-border);
    border-radius: var(--radius-card);
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.sc-lot-card__head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.sc-lot-title-wrap { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.sc-lot-title { margin: 0; font-size: 0.96rem; font-weight: 700; }
.sc-lot-price { display: flex; align-items: baseline; gap: 5px; }
.sc-lot-price strong { font-size: 0.98rem; font-weight: 800; color: var(--dp-primary); }
.sc-lot-price span { font-size: 0.74rem; color: var(--dp-on-surface-variant); }

.sc-lot-specs {
    margin: 0;
    padding-top: 10px;
    border-top: 1px solid var(--dp-surface-container);
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px 14px;
    font-size: 0.76rem;
}
.sc-lot-specs dt { color: var(--dp-on-surface-variant); }
.sc-lot-specs dd { margin: 2px 0 0; font-weight: 600; color: var(--dp-on-surface); }
.is-span-2 { grid-column: span 2; }
.sc-lot-card__actions { display: flex; justify-content: flex-end; gap: 8px; }

/* Quick Chips */
.sc-chips { display: flex; flex-wrap: wrap; gap: 8px; padding-top: 2px; }
.sc-chip {
    padding: 6px 14px;
    border-radius: 9999px;
    border: 0;
    background: var(--dp-surface-container-low);
    color: var(--dp-on-surface);
    font-family: var(--dp-font-sans);
    font-size: 0.76rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 150ms ease;
}
.sc-chip:hover { background: var(--dp-surface-container-high); }

/* Composer */
.sc-composer {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 8px 8px 16px;
    border-radius: 16px;
    background: var(--dp-surface-container-lowest);
    border: 1px solid var(--card-border);
    box-shadow: 0 14px 32px rgba(25, 28, 30, 0.05);
}
.sc-composer__input {
    flex: 1;
    min-width: 0;
    border: 0;
    background: transparent;
    font-family: var(--dp-font-sans);
    font-size: 0.88rem;
    color: var(--dp-on-surface);
    outline: none;
}
.sc-composer__send { flex-shrink: 0; border-radius: 12px; padding: 10px 18px; }

/* Drawer & Modal */
.sc-backdrop {
    position: fixed;
    inset: 0;
    z-index: 60;
    background: rgba(25, 28, 30, 0.35);
    display: flex;
    justify-content: flex-end;
}
.sc-drawer {
    width: 100%;
    max-width: 400px;
    height: 100%;
    background: var(--dp-surface-container-lowest);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: -12px 0 32px rgba(25, 28, 30, 0.14);
}
.sc-modal {
    margin: auto;
    width: min(760px, 92vw);
    background: var(--dp-surface-container-lowest);
    border-radius: var(--radius-card);
    border: 1px solid var(--card-border);
    overflow: hidden;
    box-shadow: 0 20px 48px rgba(25, 28, 30, 0.2);
}
.sc-drawer__head {
    padding: 16px 20px;
    border-bottom: 1px solid var(--card-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.sc-drawer__title { margin: 0; font-size: 1rem; font-weight: 700; }
.sc-drawer__body { padding: 16px 20px; flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 12px; }
.sc-drawer__foot {
    padding: 16px 20px;
    border-top: 1px solid var(--card-border);
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.sc-drawer__total { display: flex; justify-content: space-between; align-items: baseline; font-size: 0.9rem; }

.sc-cart-item {
    padding: 12px;
    border-radius: var(--radius-control);
    background: var(--dp-surface-container-low);
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.sc-cart-item__top, .sc-cart-item__meta { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 0.78rem; }

.sc-table-wrap { overflow-x: auto; }
.sc-table { width: 100%; border-collapse: collapse; font-size: 0.8rem; text-align: left; }
.sc-table th { padding: 10px 14px; background: var(--dp-surface-container-low); font-size: 0.7rem; text-transform: uppercase; color: var(--dp-on-surface-variant); }
.sc-table td { padding: 12px 14px; border-top: 1px solid var(--card-border); }

.sc-icon-btn {
    border: 0;
    background: transparent;
    color: var(--dp-on-surface-variant);
    cursor: pointer;
    padding: 4px;
    border-radius: var(--radius-control);
}
.sc-icon-btn:hover { background: var(--dp-surface-container-low); }
.sc-link-btn { border: 0; background: transparent; color: var(--dp-secondary); font-size: 0.74rem; font-weight: 700; cursor: pointer; }

/* Helpers & Toast */
.sc-mono { font-family: var(--dp-font-mono); font-variant-numeric: tabular-nums; }
.sc-primary { color: var(--dp-primary); }
.sc-muted-xs { margin: 2px 0 0; font-size: 0.74rem; color: var(--dp-on-surface-variant); }
.sc-muted-sm { margin: 0; font-size: 0.84rem; color: var(--dp-on-surface-variant); }
.is-strong { font-weight: 600; }
.is-semibold { font-weight: 600; }
.is-bold { font-weight: 700; }

.sc-toast {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 70;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border-radius: var(--radius-card);
    background: var(--dp-inverse-surface);
    color: var(--dp-inverse-on-surface);
    font-size: 0.8rem;
    font-weight: 600;
    box-shadow: 0 10px 25px rgba(25, 28, 30, 0.18);
}
.sc-toast__icon { color: var(--dp-primary-fixed); }
.sc-toast-enter-active, .sc-toast-leave-active { transition: opacity 180ms ease, transform 180ms ease; }
.sc-toast-enter-from, .sc-toast-leave-to { opacity: 0; transform: translateY(8px); }

@media (max-width: 680px) {
    .sc-lot-specs { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .is-span-2 { grid-column: span 1; }
}
</style>

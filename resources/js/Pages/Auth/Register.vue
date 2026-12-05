<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { View, Hide, ArrowRight } from '@element-plus/icons-vue';
import InputError from '@/Components/InputError.vue';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import SubmitButton from '@/Components/Button/SubmitButton.vue';

const form = useForm({
    first_name: '',
    last_name: '',
    telephone: '',
    email: '',
    password: '',
    password_confirmation: '',
    terms: false,
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

function handleGoogleSignUp() {
    // A real, cross-origin browser redirect to Google's consent screen —
    // not an Inertia visit, which can't follow a redirect off-origin.
    window.location.href = route('auth.google.redirect');
}

const passwordStrength = computed(() => {
    const password = form.password;
    if (!password) return { score: 0, label: '', color: '#e3dcd0' };

    let score = 0;
    if (password.length >= 8) score += 1;
    if (password.length >= 12) score += 1;
    if (/[a-z]/.test(password)) score += 1;
    if (/[A-Z]/.test(password)) score += 1;
    if (/\d/.test(password)) score += 1;
    if (/[@$!%*#?&^()_+\-=\[\]{};':"\\|,.<>\/?`~]/.test(password)) score += 1;

    if (score <= 2) return { score, label: 'Weak', color: '#dc2626' };
    if (score <= 4) return { score, label: 'Fair', color: '#d97706' };
    if (score <= 5) return { score, label: 'Good', color: '#234d3d' };
    return { score, label: 'Strong', color: '#10261f' };
});

const strengthBars = computed(() => Math.min(4, Math.ceil((passwordStrength.value.score / 6) * 4)));

const passwordMatch = computed(() => {
    if (!form.password_confirmation) return { state: 'empty', text: '' };
    if (form.password === form.password_confirmation) {
        if (form.password.length >= 8) return { state: 'match', text: 'Passwords match' };
        return { state: 'empty', text: '' };
    }
    return { state: 'mismatch', text: 'Passwords do not match' };
});
</script>

<template>
    <Head title="Register" />

    <div class="auth-shell min-h-screen lg:flex">
        <!-- LEFT: Brand panel -->
        <div class="auth-brand hidden lg:flex lg:flex-col lg:justify-between lg:flex-[0_0_44%] lg:max-w-[44%] px-14 py-12 text-white relative overflow-hidden">
            <div class="auth-brand__grid" aria-hidden="true" />
            <div class="auth-brand__glow" aria-hidden="true" />

            <!-- Top Brand Header -->
            <div class="flex items-center justify-between relative z-10">
                <Link :href="route('home')" class="flex items-center gap-3 no-underline">
                    <span class="auth-mark-wrap">
                        <ApplicationMark class="h-7 w-7" />
                    </span>
                    <div>
                        <div class="font-bold text-[#faf8f4] text-lg leading-none tracking-tight">Bean Origin</div>
                        <div class="font-mono text-[10.5px] tracking-[0.14em] uppercase text-[#d4af63] mt-1">Digital Exchange</div>
                    </div>
                </Link>

            </div>

            <!-- Center Value Proposition -->
            <div class="my-auto py-10 relative z-10 max-w-lg">
                <div class="inline-flex items-center gap-2 text-[11px] font-mono uppercase tracking-[0.14em] text-[#d4af63] mb-4">
                    <span>Origin-to-Roastery Trade Desk</span>
                </div>

                <h1 class="text-[38px] leading-[1.12] font-extrabold text-[#faf8f4] tracking-[-0.025em] mb-5">
                    The digital exchange for physical coffee.
                </h1>

                <p class="text-[#faf8f4]/70 text-[15.5px] leading-relaxed mb-8">
                    Discover verified lots, connect directly with East African dry mills and cooperatives, and settle trades through automated escrow custody.
                </p>

                <!-- Subtle Architectural Highlights -->
                <div class="auth-pillars">
                    <div class="auth-pillar">
                        <span class="auth-pillar__code">01</span>
                        <div>
                            <div class="auth-pillar__title">Verified Origin Lots</div>
                            <div class="auth-pillar__sub">Graded Arabica &amp; Robusta with full lot records</div>
                        </div>
                    </div>
                    <div class="auth-pillar">
                        <span class="auth-pillar__code">02</span>
                        <div>
                            <div class="auth-pillar__title">Direct Counterparty Desk</div>
                            <div class="auth-pillar__sub">East African dry mills, cooperatives &amp; global buyers</div>
                        </div>
                    </div>
                    <div class="auth-pillar">
                        <span class="auth-pillar__code">03</span>
                        <div>
                            <div class="auth-pillar__title">Automated Escrow Custody</div>
                            <div class="auth-pillar__sub">Structured trade settlement &amp; custody milestones</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Attribution -->
            <div class="flex items-center justify-between text-[#faf8f4]/50 text-xs relative z-10">
                <span class="font-semibold text-[#faf8f4]/90">Bean Origin Physical Commodity Exchange</span>
                <span class="font-mono text-[11px] text-[#d4af63]/80">UGANDA · GLOBAL</span>
            </div>
        </div>

        <!-- RIGHT: Form panel -->
        <div class="auth-form-side flex-1 lg:flex-[0_0_56%] lg:max-w-[56%] flex flex-col justify-between px-5 py-7 sm:px-10 lg:px-16 lg:py-10">
            <!-- Mobile brand header -->
            <div class="lg:hidden flex items-center justify-between pb-4">
                <Link :href="route('home')" class="flex items-center gap-2.5 no-underline">
                    <span class="auth-mark-wrap auth-mark-wrap--mobile">
                        <ApplicationMark class="h-6 w-6" />
                    </span>
                    <div>
                        <span class="font-bold text-base text-[#10261f] block leading-none">Bean Origin</span>
                        <span class="font-mono text-[10px] tracking-[0.1em] uppercase text-[#66706a]">Digital Exchange</span>
                    </div>
                </Link>
            </div>

            <!-- Centered Elevated Form Card -->
            <div class="my-auto w-full max-w-[500px] mx-auto">
                <div class="auth-card">
                    <div v-if="Object.keys(form.errors).length > 0" class="auth-alert auth-alert--error">
                        <div>
                            <strong>Please correct the following:</strong>
                            <ul class="list-disc list-inside mt-1 space-y-0.5">
                                <li v-for="(error, key) in form.errors" :key="key">{{ error }}</li>
                            </ul>
                        </div>
                    </div>

                    <div class="mb-6">
                        <h2 class="text-[26px] sm:text-[28px] font-extrabold text-[#10261f] mb-1.5 tracking-[-0.02em]">
                            Create your account
                        </h2>
                        <p class="text-[#5a655f] text-[14.5px] leading-relaxed m-0">
                            Join Bean Origin and start trading coffee digitally.
                        </p>
                    </div>

                    <button type="button" class="auth-google-btn" @click="handleGoogleSignUp">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.66-5.17 3.66-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.16 0 9.97 0 12c0 2.03.45 3.84 1.25 5.42l4.03-3.15z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                        </svg>
                        <span>Continue with Google Workspace</span>
                    </button>

                    <div class="auth-divider">
                        <span>or register with email</span>
                    </div>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="first_name" class="auth-label">First Name</label>
                                <input
                                    id="first_name"
                                    v-model="form.first_name"
                                    type="text"
                                    class="auth-field mt-1.5"
                                    autofocus
                                    required
                                    autocomplete="given-name"
                                    placeholder="Moses"
                                />
                                <InputError class="mt-1.5" :message="form.errors.first_name" />
                            </div>
                            <div>
                                <label for="last_name" class="auth-label">Last Name</label>
                                <input
                                    id="last_name"
                                    v-model="form.last_name"
                                    type="text"
                                    class="auth-field mt-1.5"
                                    required
                                    autocomplete="family-name"
                                    placeholder="Kato"
                                />
                                <InputError class="mt-1.5" :message="form.errors.last_name" />
                            </div>
                        </div>

                        <div>
                            <label for="telephone" class="auth-label">Telephone</label>
                            <input
                                id="telephone"
                                v-model="form.telephone"
                                type="tel"
                                class="auth-field mt-1.5"
                                required
                                autocomplete="tel"
                                placeholder="+256 752 567 534"
                            />
                            <InputError class="mt-1.5" :message="form.errors.telephone" />
                        </div>

                        <div>
                            <label for="email" class="auth-label">Email Address</label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                class="auth-field mt-1.5"
                                required
                                autocomplete="username"
                                placeholder="kato.moses@origincoffee.ug"
                            />
                            <InputError class="mt-1.5" :message="form.errors.email" />
                        </div>

                        <div>
                            <label for="password" class="auth-label">Password</label>
                            <div class="relative mt-1.5">
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    class="auth-field pr-11"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Create a password"
                                />
                                <button
                                    type="button"
                                    class="auth-password-toggle"
                                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                    @click="showPassword = !showPassword"
                                >
                                    <el-icon :size="16"><component :is="showPassword ? Hide : View" /></el-icon>
                                </button>
                            </div>

                            <div v-if="form.password" class="mt-2">
                                <div class="grid grid-cols-4 gap-1.5">
                                    <div
                                        v-for="n in 4"
                                        :key="n"
                                        class="h-1.5 rounded-full transition-colors duration-200"
                                        :style="{ backgroundColor: n <= strengthBars ? passwordStrength.color : '#ebe5dc' }"
                                    ></div>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-[#66706a] mt-1.5">
                                    <span>At least 8 characters, mixed case, numbers &amp; symbols.</span>
                                    <span class="font-bold" :style="{ color: passwordStrength.color }">{{ passwordStrength.label }}</span>
                                </div>
                            </div>
                            <InputError class="mt-1.5" :message="form.errors.password" />
                        </div>

                        <div>
                            <label for="password_confirmation" class="auth-label">Confirm Password</label>
                            <div class="relative mt-1.5">
                                <input
                                    id="password_confirmation"
                                    v-model="form.password_confirmation"
                                    :type="showPasswordConfirmation ? 'text' : 'password'"
                                    class="auth-field pr-11"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Confirm your password"
                                />
                                <button
                                    type="button"
                                    class="auth-password-toggle"
                                    :aria-label="showPasswordConfirmation ? 'Hide password' : 'Show password'"
                                    @click="showPasswordConfirmation = !showPasswordConfirmation"
                                >
                                    <el-icon :size="16"><component :is="showPasswordConfirmation ? Hide : View" /></el-icon>
                                </button>
                            </div>
                            <div
                                v-if="passwordMatch.state !== 'empty'"
                                class="flex items-center gap-1.5 text-xs font-medium mt-1.5"
                                :class="passwordMatch.state === 'match' ? 'text-[#18382c]' : 'text-red-600'"
                            >
                                <span
                                    class="w-1.5 h-1.5 rounded-full"
                                    :class="passwordMatch.state === 'match' ? 'bg-[#18382c]' : 'bg-red-500'"
                                ></span>
                                {{ passwordMatch.text }}
                            </div>
                            <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
                        </div>

                        <label
                            v-if="$page.props.jetstream?.hasTermsAndPrivacyPolicyFeature"
                            class="flex items-start gap-2.5 pt-1 cursor-pointer select-none"
                        >
                            <input id="terms" v-model="form.terms" type="checkbox" name="terms" required class="auth-checkbox mt-0.5" />
                            <span class="text-xs text-[#4a554f] leading-normal">
                                I agree to the Bean Origin
                                <a target="_blank" :href="route('terms.show')" class="text-[#10261f] font-semibold no-underline hover:underline">Terms of Service</a>
                                and
                                <a target="_blank" :href="route('policy.show')" class="text-[#10261f] font-semibold no-underline hover:underline">Privacy Policy</a>.
                            </span>
                        </label>
                        <InputError :message="form.errors.terms" />

                        <div class="pt-1">
                            <SubmitButton class="auth-submit w-full" :loading="form.processing" :disabled="form.processing">
                                <span>Create Account</span>
                                <el-icon :size="15"><ArrowRight /></el-icon>
                            </SubmitButton>
                        </div>
                    </form>
                </div>

                <div class="text-center mt-6">
                    <span class="text-[#5a655f] text-[14px]">Already have a Bean Origin account?</span>
                    <Link :href="route('login')" class="text-[#10261f] font-bold text-[14px] no-underline hover:underline ml-1.5">
                        Sign In
                    </Link>
                </div>
            </div>

            <!-- Clean Minimal Footer -->
            <div class="text-center text-[#7a847e] pt-6">
                <p class="text-[12.5px] mb-1">
                    By continuing, you agree to Bean Origin's
                    <a href="#" class="text-[#10261f] font-semibold no-underline hover:underline">Terms of Exchange</a>
                    and
                    <a href="#" class="text-[#10261f] font-semibold no-underline hover:underline">Privacy Policy</a>.
                </p>
                <p class="font-mono text-[11px] text-[#8d9691] m-0">
                    © 2026 Bean Origin Physical Commodity Exchange Ltd. All rights reserved.
                </p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.auth-shell {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    background: #faf8f4;
    -webkit-font-smoothing: antialiased;
}

/* ── Left Brand Panel ───────────────────────────────────────────── */
.auth-brand {
    background: linear-gradient(155deg, #10261f 0%, #091813 62%, #07120e 100%);
}

.auth-brand__grid {
    position: absolute;
    inset: 0;
    background-image:
        linear-gradient(to right, rgba(255, 255, 255, 0.03) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
    background-size: 40px 40px;
    mask-image: radial-gradient(circle at 35% 40%, black 35%, transparent 85%);
    pointer-events: none;
}

.auth-brand__glow {
    position: absolute;
    top: -12%;
    right: -18%;
    width: 460px;
    height: 460px;
    border-radius: 9999px;
    background: radial-gradient(circle, rgba(212, 175, 99, 0.14) 0%, rgba(16, 38, 31, 0) 70%);
    pointer-events: none;
}

.auth-mark-wrap {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    border-radius: 11px;
    background: #faf8f4;
    box-shadow: 0 8px 20px -6px rgba(0, 0, 0, 0.35);
    overflow: hidden;
}

.auth-mark-wrap--mobile {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    background: #ffffff;
    box-shadow: 0 4px 12px -4px rgba(16, 38, 31, 0.18);
}

.auth-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 11px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.06);
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.1em;
    color: rgba(250, 248, 244, 0.78);
}

.auth-status-dot {
    width: 6px;
    height: 6px;
    border-radius: 9999px;
    background: #d4af63;
}

.auth-pillars {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.auth-pillar {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 13px 16px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.045);
    backdrop-filter: blur(8px);
}

.auth-pillar__code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11px;
    font-weight: 700;
    color: #d4af63;
    padding-top: 2px;
}

.auth-pillar__title {
    font-size: 13.5px;
    font-weight: 700;
    color: #faf8f4;
    line-height: 1.3;
}

.auth-pillar__sub {
    font-size: 12.5px;
    color: rgba(250, 248, 244, 0.58);
    margin-top: 2px;
}

/* ── Right Form Surface & Card ──────────────────────────────────── */
.auth-form-side {
    background: #faf8f4;
}

.auth-card {
    background: #ffffff;
    border-radius: 20px;
    padding: 28px 24px;
    box-shadow:
        0 20px 44px -24px rgba(16, 38, 31, 0.16),
        0 4px 12px -4px rgba(16, 38, 31, 0.05);
}

@media (min-width: 640px) {
    .auth-card {
        padding: 36px 36px;
    }
}

.auth-alert {
    border-radius: 10px;
    font-size: 13.5px;
    line-height: 1.45;
    padding: 0.75rem 0.95rem;
    display: flex;
    align-items: flex-start;
    gap: 0.6rem;
    margin-bottom: 1.25rem;
}

.auth-alert--error {
    background: #fef2f2;
    color: #991b1b;
}

.auth-label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #2f3b35;
    letter-spacing: 0.01em;
}

.auth-field {
    width: 100%;
    height: 45px;
    border-radius: 10px;
    border: 1px solid #e3dcd0;
    background: #fcfbf9;
    padding: 0.65rem 0.95rem;
    font-size: 14.5px;
    color: #10261f;
    outline: none;
    transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
    box-sizing: border-box;
}

.auth-field::placeholder {
    color: #96a09a;
    font-weight: 400;
}

.auth-field:hover {
    border-color: #cfc5b4;
}

.auth-field:focus {
    background: #ffffff;
    border-color: #18382c;
    box-shadow: 0 0 0 3.5px rgba(24, 56, 44, 0.1);
}

.auth-password-toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #84908a;
    padding: 5px;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    transition: color 0.15s ease, background-color 0.15s ease;
}

.auth-password-toggle:hover {
    color: #10261f;
    background: #f3efe8;
}

.auth-checkbox {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    accent-color: #10261f;
    cursor: pointer;
}

.auth-google-btn {
    height: 46px;
    width: 100%;
    background: #ffffff;
    border: 1px solid #e3dcd0;
    color: #10261f;
    font-weight: 600;
    font-size: 14px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    cursor: pointer;
    transition: all 0.16s ease;
}

.auth-google-btn:hover {
    background: #faf8f4;
    border-color: #cfc5b4;
    box-shadow: 0 4px 12px -6px rgba(16, 38, 31, 0.14);
}

.auth-divider {
    display: flex;
    align-items: center;
    text-align: center;
    margin: 1.35rem 0;
    color: #8c9690;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.08em;
}

.auth-divider::before,
.auth-divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #ece6dc;
}

.auth-divider span {
    padding: 0 0.85rem;
}

:deep(.auth-submit.submit-button.el-button) {
    background: #10261f !important;
    border-color: #10261f !important;
    color: #faf8f4 !important;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
    text-transform: none !important;
    letter-spacing: -0.01em !important;
    font-size: 14.5px !important;
    font-weight: 700 !important;
    height: 48px;
    border-radius: 10px !important;
    box-shadow: 0 10px 22px -12px rgba(16, 38, 31, 0.55) !important;
    transition: all 0.18s ease !important;
}

:deep(.auth-submit.submit-button.el-button:hover),
:deep(.auth-submit.submit-button.el-button:focus-visible) {
    background: #18382c !important;
    border-color: #18382c !important;
    color: #ffffff !important;
    transform: translateY(-1px);
}

:deep(.auth-submit .submit-button__content) {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
</style>

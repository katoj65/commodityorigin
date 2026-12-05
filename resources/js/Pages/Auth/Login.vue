<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { View, Hide, ArrowRight, Lock, CircleCheckFilled } from '@element-plus/icons-vue';
import InputError from '@/Components/InputError.vue';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import SubmitButton from '@/Components/Button/SubmitButton.vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        remember: form.remember ? 'on' : '',
    })).post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const showPassword = ref(false);

function handleGoogleSignIn() {
    // A real, cross-origin browser redirect to Google's consent screen —
    // not an Inertia visit, which can't follow a redirect off-origin.
    window.location.href = route('auth.google.redirect');
}
</script>

<template>
    <Head title="Log in" />

    <div class="auth-shell min-h-screen lg:flex">
        <!-- LEFT: Brand panel -->
        <div class="auth-brand hidden lg:flex lg:flex-col lg:justify-between lg:flex-[0_0_46%] lg:max-w-[46%] px-14 py-12 text-white relative overflow-hidden">
            <div class="auth-brand__grid" aria-hidden="true" />
            <div class="auth-brand__glow" aria-hidden="true" />

            <!-- Top Brand Header -->
            <div class="flex items-center justify-between relative z-10">
                <Link :href="route('home')" class="flex items-center gap-3 no-underline group">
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
                            <div class="auth-pillar__sub">Graded Arabica & Robusta with full lot records</div>
                        </div>
                    </div>
                    <div class="auth-pillar">
                        <span class="auth-pillar__code">02</span>
                        <div>
                            <div class="auth-pillar__title">Direct Counterparty Desk</div>
                            <div class="auth-pillar__sub">East African dry mills, cooperatives & global buyers</div>
                        </div>
                    </div>
                    <div class="auth-pillar">
                        <span class="auth-pillar__code">03</span>
                        <div>
                            <div class="auth-pillar__title">Automated Escrow Custody</div>
                            <div class="auth-pillar__sub">Structured trade settlement & custody milestones</div>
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
        <div class="auth-form-side flex-1 lg:flex-[0_0_54%] lg:max-w-[54%] flex flex-col justify-between px-5 py-7 sm:px-10 lg:px-16 lg:py-10">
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
            <div class="my-auto w-full max-w-[448px] mx-auto">
                <div class="auth-card">
                    <div v-if="form.errors.email" class="auth-alert auth-alert--error">
                        <el-icon :size="18" class="flex-shrink-0 mt-0.5"><Lock /></el-icon>
                        <div><strong>Sign in failed:</strong> {{ form.errors.email }}</div>
                    </div>
                    <div v-if="status" class="auth-alert auth-alert--success">
                        <el-icon :size="18" class="flex-shrink-0 mt-0.5"><CircleCheckFilled /></el-icon>
                        <div>{{ status }}</div>
                    </div>

                    <div class="mb-6">
                        <h2 class="text-[26px] sm:text-[28px] font-extrabold text-[#10261f] mb-1.5 tracking-[-0.02em]">
                            Welcome back
                        </h2>
                        <p class="text-[#5a655f] text-[14.5px] leading-relaxed m-0">
                            Sign in to your Bean Origin commodity trading account.
                        </p>
                    </div>

                    <button type="button" class="auth-google-btn" @click="handleGoogleSignIn">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.66-5.17 3.66-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.16 0 9.97 0 12c0 2.03.45 3.84 1.25 5.42l4.03-3.15z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                        </svg>
                        <span>Continue with Google Workspace</span>
                    </button>

                    <div class="auth-divider">
                        <span>or sign in with email</span>
                    </div>

                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <label for="email" class="auth-label">Email Address</label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                class="auth-field mt-1.5"
                                autofocus
                                required
                                autocomplete="username"
                                placeholder="Enter your work email"
                            />
                            <InputError class="mt-1.5" :message="form.errors.email" />
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-4">
                                <label for="password" class="auth-label">Password</label>
                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="text-[#234d3d] font-medium text-[12.5px] no-underline hover:text-[#10261f] hover:underline transition-colors"
                                >
                                    Forgot password?
                                </Link>
                            </div>
                            <div class="relative mt-1.5">
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    class="auth-field pr-11"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                />
                                <button
                                    type="button"
                                    class="auth-password-toggle"
                                    aria-label="Show or hide password"
                                    @click="showPassword = !showPassword"
                                >
                                    <el-icon :size="16"><component :is="showPassword ? Hide : View" /></el-icon>
                                </button>
                            </div>
                            <InputError class="mt-1.5" :message="form.errors.password" />
                        </div>

                        <div class="pt-0.5">
                            <label class="inline-flex items-center gap-2.5 text-[13.5px] text-[#4a554f] cursor-pointer select-none">
                                <input v-model="form.remember" type="checkbox" name="remember" class="auth-checkbox" />
                                <span>Remember me on this browser</span>
                            </label>
                        </div>

                        <div class="pt-1">
                            <SubmitButton class="auth-submit w-full" :loading="form.processing" :disabled="form.processing">
                                <span>Sign In</span>
                                <el-icon :size="15"><ArrowRight /></el-icon>
                            </SubmitButton>
                        </div>
                    </form>
                </div>

                <div class="text-center mt-6">
                    <span class="text-[#5a655f] text-[14px]">Don't have a Bean Origin account?</span>
                    <Link :href="route('register')" class="text-[#10261f] font-bold text-[14px] no-underline hover:underline ml-1.5">
                        Create an account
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

.auth-alert--success {
    background: #eef6f1;
    color: #10261f;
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
    height: 46px;
    border-radius: 10px;
    border: 1px solid #e3dcd0;
    background: #fcfbf9;
    padding: 0.7rem 0.95rem;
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

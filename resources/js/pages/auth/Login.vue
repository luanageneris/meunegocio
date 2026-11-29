<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, onBeforeUnmount, onMounted } from 'vue';
import { useAuth } from '@/composables/useAuth';
import { usePrivacy } from '@/composables/usePrivacy';
import { Eye, EyeOff, Moon, Sun } from 'lucide-vue-next';
import logoUrl from '../../../img/icon-logo.svg';
import Footer from '@/components/Footer.vue';
import AppInlineNotice from '@/components/AppInlineNotice.vue';
import AuthInput from '@/components/AuthInput.vue';
import AuthPrimaryButton from '@/components/AuthPrimaryButton.vue';
import { useAppearance } from '@/composables/useAppearance';

const auth = useAuth();
const isLoading = ref(false);
const showCookieBanner = ref(false);
const inlineErrorMessage = ref('');
const email = ref('');
const password = ref('');
const showPassword = ref(false);
const rememberMe = ref(false);
const { isPrivacyMode, togglePrivacy } = usePrivacy();
const { appearance, updateAppearance } = useAppearance();

const soapBubbles = [
    { size: 38, left: 4, delay: 0, duration: 12 },
    { size: 18, left: 10, delay: 3, duration: 9 },
    { size: 72, left: 17, delay: 7, duration: 15 },
    { size: 28, left: 25, delay: 1, duration: 11 },
    { size: 52, left: 31, delay: 5, duration: 14 },
    { size: 14, left: 38, delay: 8, duration: 8 },
    { size: 64, left: 46, delay: 2, duration: 16 },
    { size: 24, left: 54, delay: 9, duration: 10 },
    { size: 44, left: 62, delay: 4, duration: 13 },
    { size: 20, left: 72, delay: 6, duration: 9 },
    { size: 58, left: 82, delay: 10, duration: 17 },
    { size: 32, left: 91, delay: 12, duration: 12 },
];

function toggleTheme() {
    updateAppearance(appearance.value === 'dark' ? 'light' : 'dark');
}

const dismissInlineErrorMessage = () => {
    inlineErrorMessage.value = '';
};

const normalizeLoginErrorMessage = (message: string) => {
    const normalized = String(message || '').trim().toLowerCase();
    const knownGenericCredentialErrors = [
        'these credentials do not match our records.',
        'auth.failed',
    ];

    if (knownGenericCredentialErrors.includes(normalized)) {
        return 'As credenciais informadas não correspondem aos nossos registros.';
    }

    return message;
};

const refreshCsrfToken = async () => {
    const response = await fetch('/auth/csrf-token', {
        credentials: 'include',
        headers: {
            Accept: 'application/json',
            'Cache-Control': 'no-cache',
        },
    });

    if (!response.ok) {
        throw new Error('Não foi possível preparar o acesso. Recarregue a página e tente novamente.');
    }

    const payload = await response.json() as { data?: { token?: string } };
    const token = payload.data?.token;

    if (!token) {
        throw new Error('Não foi possível preparar o acesso. Recarregue a página e tente novamente.');
    }

    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', token);

    return token;
};

const ensureAuthenticatedUserRedirect = async () => {
    const serverUser = await auth.fetchCurrentUser();

    if (!serverUser) {
        return false;
    }

    await redirectAfterAuthentication();
    return true;
};

const redirectAfterAuthentication = async () => {
    const serverUser = await auth.fetchCurrentUser();
    const currentEmail = (serverUser?.email || auth.user.value?.email || '').trim().toLowerCase();
    const destination = currentEmail === 'admin@meunegocio.cloud' ? '/admin/usuarios' : '/dashboard';
    window.location.href = destination;
};

const handleEmailLogin = async () => {
    const trimmedEmail = email.value.trim();

    if (!trimmedEmail || !password.value) {
        inlineErrorMessage.value = 'Informe seu e-mail e sua senha para continuar.';
        return;
    }

    isLoading.value = true;
    inlineErrorMessage.value = '';

    try {
        const csrfToken = await refreshCsrfToken();

        router.post('/login', {
            email: trimmedEmail,
            password: password.value,
            remember: rememberMe.value,
        }, {
            headers: {
                'X-CSRF-TOKEN': csrfToken,
            },
            preserveScroll: true,
            onSuccess: async () => {
                localStorage.setItem('rememberLogin', rememberMe.value ? 'true' : 'false');
                await redirectAfterAuthentication();
            },
            onError: (errors: Record<string, string>) => {
                const firstError = Object.values(errors)[0] || 'Não foi possível entrar no sistema.';
                inlineErrorMessage.value = normalizeLoginErrorMessage(firstError);
                isLoading.value = false;
            },
            onFinish: () => {
                isLoading.value = false;
            },
        });
    } catch (error) {
        inlineErrorMessage.value = error instanceof Error
            ? error.message
            : 'Sua sessão expirou. Tente entrar novamente.';
        isLoading.value = false;
    }
};

const closeCookieBanner = () => {
    showCookieBanner.value = false;
    localStorage.setItem('cookiesAccepted', 'true');
};

const handlePageShow = async (event: PageTransitionEvent) => {
    if (!event.persisted) {
        return;
    }

    await ensureAuthenticatedUserRedirect();
};

const handleInvalidInertiaResponse = (event: Event) => {
    const invalidEvent = event as CustomEvent<{ response: { status: number } }>;

    if (invalidEvent.detail.response.status !== 419) {
        return;
    }

    invalidEvent.preventDefault();
    inlineErrorMessage.value = 'Sua sessão expirou. Seus dados foram mantidos; tente entrar novamente.';
    isLoading.value = false;
    void refreshCsrfToken().catch(() => {
        inlineErrorMessage.value = 'Sua sessão expirou. Tente entrar novamente ou recarregue a página.';
    });
};

onMounted(() => {
    window.addEventListener('pageshow', handlePageShow);
    document.addEventListener('inertia:invalid', handleInvalidInertiaResponse);

    void ensureAuthenticatedUserRedirect().then((wasRedirected) => {
        if (wasRedirected) {
            return;
        }

        const accepted = localStorage.getItem('cookiesAccepted');
        if (!accepted) {
            showCookieBanner.value = true;
        }

        rememberMe.value = localStorage.getItem('rememberLogin') === 'true'
            || localStorage.getItem('rememberPassword') === 'true';

        const urlParams = new URLSearchParams(window.location.search);
        const error = urlParams.get('error');

        if (error === 'session_expired') {
            inlineErrorMessage.value = 'Sua sessão expirou durante o login. Tente novamente.';
        }
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('pageshow', handlePageShow);
    document.removeEventListener('inertia:invalid', handleInvalidInertiaResponse);
});
</script>

<template>
    <div class="h-dvh overflow-hidden flex flex-col relative bg-background">
        <Head title="Login - MEU NEGÓCIO" />

        <!-- Theme Toggle - fixed top right -->
        <button
            @click="toggleTheme"
            :aria-label="appearance === 'dark' ? 'Ativar modo claro' : 'Ativar modo escuro'"
            class="fixed top-4 right-4 z-50 inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/80 dark:bg-card/80 backdrop-blur border border-gray-200 dark:border-border text-gray-600 dark:text-muted-foreground hover:text-orange-500 dark:hover:text-orange-400 shadow-sm transition-colors cursor-pointer"
        >
            <Sun v-if="appearance === 'dark'" class="h-4 w-4" />
            <Moon v-else class="h-4 w-4" />
        </button>
        
        <!-- Cookie Banner - Bottom -->
        <div
            v-if="showCookieBanner"
            class="fixed bottom-0 left-0 right-0 z-50 bg-amber-50 dark:bg-card border-t-2 border-amber-200 dark:border-border px-4 py-3 md:py-2 shadow-[0_-4px_12px_rgba(0,0,0,0.08)]"
        >
            <div class="container mx-auto relative flex items-center justify-between md:gap-4 text-xs md:text-sm">
                <p class="text-gray-700 dark:text-foreground text-center md:text-left flex-1 px-2 pr-10 md:pr-0">
                    Para garantir a melhor experiência em nosso site, utilizamos cookies. Ao continuar navegando, você concorda com o uso de cookies.
                    <Link href="/politica-de-privacidade" class="text-orange-600 hover:text-orange-700 font-semibold underline">Saiba mais em nossa Política de Privacidade</Link>
                </p>
                <button
                    @click="closeCookieBanner"
                    class="absolute top-0 right-0 md:relative md:top-auto md:right-auto text-gray-600 dark:text-muted-foreground hover:text-gray-800 dark:hover:text-foreground transition-colors p-1 md:ml-2 flex-shrink-0 cursor-pointer"
                    aria-label="Fechar banner de cookies"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 min-h-0 flex">
        <!-- Left Side - Branding -->
        <div class="hidden lg:flex lg:w-1/2 bg-gradient-to-br from-orange-400 via-orange-500 to-amber-500 p-12 flex-col justify-center items-center relative overflow-hidden">
            <span
                v-for="(bubble, index) in soapBubbles"
                :key="index"
                class="soap-bubble"
                :style="{
                    width: `${bubble.size}px`,
                    height: `${bubble.size}px`,
                    left: `${bubble.left}%`,
                    animationDelay: `${bubble.delay}s`,
                    animationDuration: `${bubble.duration}s`,
                }"
                aria-hidden="true"
            ></span>
            
            <div class="relative z-10 text-center text-white max-w-md">
                <img :src="logoUrl" alt="MEU NEGÓCIO" class="w-48 h-48 mx-auto mb-8 drop-shadow-2xl" />
                <h1 class="text-5xl font-bold mb-6 drop-shadow-lg">MEU NEGÓCIO</h1>
            </div>
            <Footer compact in-branding />
        </div>

        <!-- Right Side - Login Form -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-2 bg-gradient-to-br from-amber-50 to-orange-50 dark:bg-none dark:bg-background">
            <div class="w-full max-w-md">
                <!-- Logo for mobile -->
                <div class="lg:hidden flex items-center justify-center gap-3 mb-4 md:mb-8">
                    <img :src="logoUrl" alt="MEU NEGÓCIO" class="w-16 h-16 shrink-0" />
                    <h2 class="text-2xl font-bold text-orange-600">MEU NEGÓCIO</h2>
                </div>

                <!-- Login Card -->
                <div class="bg-white dark:bg-card rounded-2xl shadow-2xl dark:shadow-none dark:border-2 p-3 sm:p-4 md:p-12 border border-orange-100 dark:border-border">
                    <div class="text-center mb-4 md:mb-8">
                        <h3 class="text-2xl font-bold text-gray-800 dark:text-foreground mb-0.5">Bem-vindo!</h3>
                        <p class="text-gray-600 dark:text-muted-foreground">Faça login para continuar</p>
                    </div>

                    <form @submit.prevent="handleEmailLogin" class="space-y-2 md:space-y-4">
                        <div>
                            <AuthInput
                                id="email"
                                name="email"
                                v-model="email"
                                type="email"
                                autocomplete="email"
                                aria-label="E-mail"
                                placeholder="seu@email.com"
                            />
                        </div>

                        <div>
                            <div class="relative">
                                <input
                                    id="password"
                                    name="password"
                                    v-model="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    autocomplete="current-password"
                                    aria-label="Senha"
                                    class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 md:py-3 pr-12 text-gray-800 shadow-sm outline-none transition focus:border-orange-400 focus:ring-2 focus:ring-orange-200 dark:border-border dark:bg-input dark:text-foreground"
                                    placeholder="••••••••"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-3 flex items-center text-gray-500 hover:text-gray-700 dark:text-muted-foreground dark:hover:text-foreground cursor-pointer"
                                    aria-label="Mostrar ou ocultar senha"
                                >
                                    <EyeOff v-if="showPassword" class="h-5 w-5" />
                                    <Eye v-else class="h-5 w-5" />
                                </button>
                            </div>
                        </div>

                        <label class="flex items-center gap-2 py-1 text-sm text-gray-700 dark:text-foreground cursor-pointer">
                            <input
                                v-model="rememberMe"
                                name="remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-gray-300 text-orange-500 accent-orange-500"
                            />
                            <span>Manter conectado</span>
                        </label>

                        <Transition name="login-notice">
                            <AppInlineNotice
                                v-if="inlineErrorMessage"
                                variant="error"
                                title="Falha ao entrar"
                                :message="inlineErrorMessage"
                                @dismiss="dismissInlineErrorMessage"
                            />
                        </Transition>

                        <AuthPrimaryButton
                            type="submit"
                            :disabled="isLoading"
                        >
                            {{ isLoading ? 'Entrando...' : 'Entrar' }}
                        </AuthPrimaryButton>
                    </form>

                    <div class="mt-3 md:mt-4 space-y-2 md:space-y-4">
                        <Link
                            href="/forgot-password"
                            class="block cursor-pointer text-center text-sm font-semibold text-orange-600 transition-colors hover:text-orange-700"
                        >
                            Recuperar acesso
                        </Link>

                        <button
                            @click="togglePrivacy"
                            class="w-full flex items-center justify-between gap-3 bg-gray-50 dark:bg-input border border-gray-200 dark:border-border rounded-xl py-2 md:py-3 px-4 text-gray-700 dark:text-foreground hover:bg-gray-100 dark:hover:bg-accent hover:border-orange-300 transition-all duration-200 cursor-pointer"
                        >
                            <div class="flex items-center gap-3">
                                <EyeOff v-if="isPrivacyMode" class="w-5 h-5 text-orange-500" />
                                <Eye v-else class="w-5 h-5 text-gray-500" />
                                <div class="text-left">
                                    <p class="text-sm font-medium">Modo Privacidade</p>
                                    <p class="text-xs text-gray-500 dark:text-muted-foreground">
                                        {{ isPrivacyMode ? 'Valores ocultos' : 'Valores visíveis' }}
                                    </p>
                                </div>
                            </div>
                            <div class="relative inline-block w-12 h-6 transition duration-200 ease-in-out">
                                <input
                                    type="checkbox"
                                    :checked="isPrivacyMode"
                                    class="opacity-0 w-0 h-0 peer"
                                />
                                <span
                                    class="absolute cursor-pointer top-0 left-0 right-0 bottom-0 bg-gray-300 rounded-full transition-all duration-200"
                                    :class="{ 'bg-orange-500': isPrivacyMode }"
                                >
                                    <span
                                        class="absolute h-5 w-5 left-0.5 bottom-0.5 bg-white rounded-full transition-transform duration-200"
                                        :class="{ 'translate-x-6': isPrivacyMode }"
                                    ></span>
                                </span>
                            </div>
                        </button>

                    </div>
                </div>
            </div>
        </div>
            <div class="lg:hidden">
                <Footer compact />
            </div>
        </div>
    </div>
</template>

<style scoped>
.login-notice-enter-active,
.login-notice-leave-active {
    max-height: 12rem;
    overflow: hidden;
    transition:
        opacity 220ms ease,
        transform 220ms ease,
        max-height 220ms ease,
        margin-bottom 220ms ease;
}

.login-notice-enter-from,
.login-notice-leave-to {
    max-height: 0;
    margin-bottom: 0;
    opacity: 0;
    transform: translateY(-8px) scale(0.98);
}

.soap-bubble {
    position: absolute;
    bottom: -96px;
    z-index: 1;
    border: 1px solid rgba(255, 255, 255, 0.42);
    border-radius: 9999px;
    background:
        radial-gradient(circle at 32% 28%, rgba(255, 255, 255, 0.78) 0 5%, rgba(255, 255, 255, 0.12) 18%, transparent 46%),
        radial-gradient(circle at 68% 70%, rgba(255, 255, 255, 0.08), transparent 58%);
    box-shadow:
        inset -5px -7px 12px rgba(255, 255, 255, 0.12),
        0 8px 18px rgba(255, 255, 255, 0.08);
    opacity: 0;
    animation-name: bubble-rise;
    animation-timing-function: ease-in-out;
    animation-iteration-count: infinite;
}

@keyframes bubble-rise {
    0% {
        transform: translate3d(0, 0, 0) scale(0.65);
        opacity: 0;
    }
    10% {
        opacity: 0.55;
    }
    35% {
        transform: translate3d(28px, -32vh, 0) scale(0.82);
    }
    68% {
        transform: translate3d(-22px, -68vh, 0) scale(1);
        opacity: 0.42;
    }
    100% {
        transform: translate3d(18px, -105vh, 0) scale(1.12);
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .login-notice-enter-active,
    .login-notice-leave-active {
        transition-duration: 1ms;
    }

    .soap-bubble {
        animation: none;
        opacity: 0.18;
        bottom: 12%;
    }
}
</style>

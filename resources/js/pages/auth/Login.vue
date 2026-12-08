<script setup lang="ts">
import AppInlineNotice from '@/components/AppInlineNotice.vue';
import AppTooltip from '@/components/AppTooltip.vue';
import AuthInput from '@/components/AuthInput.vue';
import AuthPrimaryButton from '@/components/AuthPrimaryButton.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useAuth } from '@/composables/useAuth';
import { usePrivacy } from '@/composables/usePrivacy';
import AuthSplitLayout from '@/layouts/auth/AuthSplitLayout.vue';
import {
    consumeLoginEmail,
    storePasswordRecoveryEmail,
} from '@/utils/passwordRecoveryEmail';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    CircleHelp,
    Cookie,
    Eye,
    EyeOff,
    ShieldCheck,
    SlidersHorizontal,
    X,
} from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { toast } from 'vue-sonner';

const auth = useAuth();
const isLoading = ref(false);
const showCookieNotice = ref(false);
const cookieNoticeError = ref('');
const cookieNoticeStorageKey = 'cookieNoticeAcknowledged';
const cookieNoticeVersion = 'v1';
let cookieNoticeTimer: ReturnType<typeof setTimeout> | null = null;
const inlineErrorMessage = ref('');
const email = ref('');
const password = ref('');
const showPassword = ref(false);
const rememberMe = ref(false);
const { isPrivacyMode, togglePrivacy } = usePrivacy();

const dismissInlineErrorMessage = () => {
    inlineErrorMessage.value = '';
};

const saveRememberPreference = () => {
    try {
        localStorage.setItem('rememberLogin', String(rememberMe.value));
    } catch (error) {
        console.error(
            'Não foi possível salvar a preferência de manter conectado:',
            error,
        );
        toast.error(
            'Não foi possível lembrar a opção de manter conectado neste navegador.',
        );
    }
};

const restoreLoginState = () => {
    try {
        const returnedEmail = consumeLoginEmail();
        if (returnedEmail) {
            email.value = returnedEmail;
        }
    } catch (error) {
        console.error('Não foi possível restaurar o e-mail no login:', error);
        toast.error(
            'Não foi possível preencher seu e-mail automaticamente. Informe-o para continuar.',
        );
    }

    try {
        const savedPreference =
            localStorage.getItem('rememberLogin') ??
            localStorage.getItem('rememberPassword');
        rememberMe.value = savedPreference === 'true';
    } catch (error) {
        console.error(
            'Não foi possível restaurar a preferência de manter conectado:',
            error,
        );
        toast.error(
            'Não foi possível restaurar sua última escolha de manter conectado.',
        );
    }
};

const preparePasswordRecovery = () => {
    try {
        storePasswordRecoveryEmail(email.value);
    } catch (error) {
        console.error(
            'Não foi possível transferir o e-mail para a recuperação de acesso:',
            error,
        );
        toast.error(
            'Não foi possível copiar o e-mail. Informe-o na página de recuperação de acesso.',
        );
    }
};

const normalizeLoginErrorMessage = (message: string) => {
    const normalized = String(message || '')
        .trim()
        .toLowerCase();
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
        throw new Error(
            'Não foi possível preparar o acesso. Recarregue a página e tente novamente.',
        );
    }

    const payload = (await response.json()) as { data?: { token?: string } };
    const token = payload.data?.token;

    if (!token) {
        throw new Error(
            'Não foi possível preparar o acesso. Recarregue a página e tente novamente.',
        );
    }

    document
        .querySelector('meta[name="csrf-token"]')
        ?.setAttribute('content', token);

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
    const currentEmail = (serverUser?.email || auth.user.value?.email || '')
        .trim()
        .toLowerCase();
    const destination =
        currentEmail === 'admin@meunegocio.cloud'
            ? '/admin/usuarios'
            : '/dashboard';
    window.location.href = destination;
};

const handleEmailLogin = async () => {
    const trimmedEmail = email.value.trim();

    if (!trimmedEmail || !password.value) {
        inlineErrorMessage.value =
            'Informe seu e-mail e sua senha para continuar.';
        return;
    }

    isLoading.value = true;
    inlineErrorMessage.value = '';

    try {
        const csrfToken = await refreshCsrfToken();

        router.post(
            '/login',
            {
                email: trimmedEmail,
                password: password.value,
                remember: rememberMe.value,
            },
            {
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                },
                preserveScroll: true,
                onSuccess: async () => {
                    await redirectAfterAuthentication();
                },
                onError: (errors: Record<string, string>) => {
                    const firstError =
                        Object.values(errors)[0] ||
                        'Não foi possível entrar no sistema.';
                    inlineErrorMessage.value =
                        normalizeLoginErrorMessage(firstError);
                    isLoading.value = false;
                },
                onFinish: () => {
                    isLoading.value = false;
                },
            },
        );
    } catch (error) {
        inlineErrorMessage.value =
            error instanceof Error
                ? error.message
                : 'Sua sessão expirou. Tente entrar novamente.';
        isLoading.value = false;
    }
};

const acknowledgeCookieNotice = () => {
    try {
        localStorage.setItem(cookieNoticeStorageKey, cookieNoticeVersion);
        showCookieNotice.value = false;
    } catch (error) {
        console.error(
            'Não foi possível salvar a confirmação do aviso de cookies:',
            error,
        );
        cookieNoticeError.value =
            'Não foi possível lembrar sua confirmação neste navegador. Você pode fechar o aviso e continuar normalmente.';
    }
};

const handlePageShow = async (event: PageTransitionEvent) => {
    if (!event.persisted) {
        return;
    }

    restoreLoginState();
    await ensureAuthenticatedUserRedirect();
};

const handleInvalidInertiaResponse = (event: Event) => {
    const invalidEvent = event as CustomEvent<{ response: { status: number } }>;

    if (invalidEvent.detail.response.status !== 419) {
        return;
    }

    invalidEvent.preventDefault();
    inlineErrorMessage.value =
        'Sua sessão expirou. Seus dados foram mantidos; tente entrar novamente.';
    isLoading.value = false;
    void refreshCsrfToken().catch(() => {
        inlineErrorMessage.value =
            'Sua sessão expirou. Tente entrar novamente ou recarregue a página.';
    });
};

onMounted(() => {
    restoreLoginState();
    window.addEventListener('pageshow', handlePageShow);
    document.addEventListener('inertia:invalid', handleInvalidInertiaResponse);

    cookieNoticeTimer = setTimeout(() => {
        cookieNoticeTimer = null;

        try {
            showCookieNotice.value =
                localStorage.getItem(cookieNoticeStorageKey) !==
                cookieNoticeVersion;
        } catch (error) {
            console.error(
                'Não foi possível consultar a confirmação do aviso de cookies:',
                error,
            );
            cookieNoticeError.value =
                'Seu navegador bloqueou o armazenamento deste aviso. Você pode fechá-lo e continuar normalmente.';
            showCookieNotice.value = true;
        }
    }, 5_000);

    void ensureAuthenticatedUserRedirect().then((wasRedirected) => {
        if (wasRedirected) {
            return;
        }

        const urlParams = new URLSearchParams(window.location.search);
        const error = urlParams.get('error');

        if (error === 'session_expired') {
            inlineErrorMessage.value =
                'Sua sessão expirou durante o login. Tente novamente.';
        }
    });
});

onBeforeUnmount(() => {
    if (cookieNoticeTimer !== null) {
        clearTimeout(cookieNoticeTimer);
    }

    window.removeEventListener('pageshow', handlePageShow);
    document.removeEventListener(
        'inertia:invalid',
        handleInvalidInertiaResponse,
    );
});
</script>

<template>
    <AuthSplitLayout title-id="login-title">
        <Head title="Login - MEU NEGÓCIO" />

        <Dialog v-model:open="showCookieNotice">
            <DialogContent
                :show-close-button="false"
                class="max-h-[calc(100dvh-2rem)] gap-5 overflow-y-auto rounded-2xl border-border/50 p-5 text-foreground data-[state=closed]:duration-500 data-[state=closed]:zoom-out-100 data-[state=closed]:slide-out-to-bottom-[calc(50dvh+50%)] data-[state=open]:duration-500 data-[state=open]:zoom-in-100 data-[state=open]:slide-in-from-bottom-[calc(50dvh+50%)] motion-reduce:transition-none motion-reduce:data-[state=closed]:animate-none motion-reduce:data-[state=open]:animate-none sm:p-8"
            >
                <DialogHeader
                    class="items-center gap-3 text-center sm:text-center"
                >
                    <div
                        class="flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary"
                    >
                        <Cookie class="size-6" aria-hidden="true" />
                    </div>
                    <DialogTitle class="text-xl font-semibold sm:text-2xl">
                        Sua privacidade importa
                    </DialogTitle>
                    <DialogDescription class="text-sm leading-relaxed">
                        Usamos cookies e armazenamento local para manter seu
                        acesso seguro e lembrar suas preferências.
                    </DialogDescription>
                </DialogHeader>

                <div
                    class="space-y-4 rounded-xl border border-border/50 bg-muted/40 p-4 text-sm"
                >
                    <div class="flex gap-3">
                        <ShieldCheck
                            class="mt-0.5 size-5 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <div>
                            <p class="font-medium">Sessão e segurança</p>
                            <p
                                class="mt-1 leading-relaxed text-muted-foreground"
                            >
                                Necessários para autenticação e proteção contra
                                acessos indevidos.
                            </p>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <SlidersHorizontal
                            class="mt-0.5 size-5 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <div>
                            <p class="font-medium">
                                Preferências no seu navegador
                            </p>
                            <p
                                class="mt-1 leading-relaxed text-muted-foreground"
                            >
                                Lembram escolhas como tema e modo de
                                privacidade.
                            </p>
                        </div>
                    </div>
                </div>

                <p
                    class="text-center text-sm leading-relaxed text-muted-foreground"
                >
                    Atualmente, não usamos cookies de publicidade nem de análise
                    de navegação. Este aviso não solicita consentimento para
                    usos opcionais.
                </p>

                <p
                    v-if="cookieNoticeError"
                    role="alert"
                    class="text-sm text-destructive"
                >
                    {{ cookieNoticeError }}
                </p>

                <div class="flex flex-col items-center gap-4">
                    <Link
                        href="/politica-de-privacidade#cookies"
                        class="rounded-sm text-sm font-medium underline underline-offset-4 transition-colors outline-none hover:text-primary focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        Ler a Política de Privacidade
                    </Link>
                    <Button
                        type="button"
                        class="h-11 w-full rounded-xl"
                        @click="acknowledgeCookieNotice"
                    >
                        Entendi
                    </Button>
                    <p
                        class="text-center text-xs leading-relaxed text-muted-foreground"
                    >
                        Ao clicar em “Entendi”, apenas lembramos que você leu
                        este aviso neste navegador.
                    </p>
                </div>

                <DialogClose as-child>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="absolute top-3 right-3 rounded-full text-muted-foreground"
                        aria-label="Fechar aviso de cookies"
                    >
                        <X class="size-4" aria-hidden="true" />
                    </Button>
                </DialogClose>
            </DialogContent>
        </Dialog>

        <div class="mb-4 text-center select-none md:mb-8">
            <h1
                id="login-title"
                class="mb-0.5 text-2xl font-bold text-gray-800 dark:text-foreground"
            >
                Bem-vindo!
            </h1>
            <p class="text-gray-600 dark:text-muted-foreground">
                Faça login para continuar
            </p>
        </div>

        <form @submit.prevent="handleEmailLogin" class="space-y-2 md:space-y-4">
            <div>
                <label
                    for="email"
                    class="mb-1 block text-sm font-medium text-gray-700 dark:text-foreground"
                >
                    E-mail
                </label>
                <AuthInput
                    id="email"
                    name="email"
                    v-model="email"
                    type="email"
                    autocomplete="email"
                    placeholder="seu@email.com"
                />
            </div>

            <div>
                <label
                    for="password"
                    class="mb-1 block text-sm font-medium text-gray-700 dark:text-foreground"
                >
                    Senha
                </label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        v-model="password"
                        :type="showPassword ? 'text' : 'password'"
                        autocomplete="current-password"
                        class="w-full rounded-xl border border-gray-300 bg-white px-4 py-2.5 pr-12 text-gray-800 shadow-sm transition outline-none focus:border-orange-400 focus:ring-2 focus:ring-orange-200 md:py-3 dark:border-border dark:bg-input dark:text-foreground"
                        placeholder="••••••••"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center text-gray-500 hover:text-gray-700 dark:text-muted-foreground dark:hover:text-foreground"
                        :aria-label="
                            showPassword ? 'Ocultar senha' : 'Mostrar senha'
                        "
                    >
                        <EyeOff
                            v-if="showPassword"
                            class="h-5 w-5"
                            aria-hidden="true"
                        />
                        <Eye v-else class="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <label
                    class="flex cursor-pointer items-center gap-2 py-1 text-sm text-gray-700 dark:text-foreground"
                >
                    <input
                        v-model="rememberMe"
                        name="remember"
                        type="checkbox"
                        @change="saveRememberPreference"
                        class="h-4 w-4 rounded border-gray-300 text-orange-500 accent-orange-500"
                    />
                    <span class="select-none">Manter conectado</span>
                </label>
                <AppTooltip
                    content="Lembra o acesso por até 15 minutos sem atividade. Use apenas em dispositivos pessoais."
                    clickable
                >
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="size-11 rounded-full text-muted-foreground"
                        aria-label="Sobre manter conectado"
                    >
                        <CircleHelp class="size-4" aria-hidden="true" />
                    </Button>
                </AppTooltip>
            </div>

            <Transition name="login-notice">
                <AppInlineNotice
                    v-if="inlineErrorMessage"
                    variant="error"
                    title="Falha ao entrar"
                    :message="inlineErrorMessage"
                    @dismiss="dismissInlineErrorMessage"
                />
            </Transition>

            <AuthPrimaryButton type="submit" :disabled="isLoading">
                {{ isLoading ? 'Entrando...' : 'Entrar' }}
            </AuthPrimaryButton>
        </form>

        <div class="mt-3 flex flex-col md:mt-4">
            <AppTooltip
                content="Oculta os valores financeiros na tela e lembra sua preferência."
                touch-label="Sobre o modo privacidade"
                touch-class="self-end"
            >
                <button
                    type="button"
                    @click="togglePrivacy"
                    :aria-pressed="isPrivacyMode"
                    class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl border border-gray-200 px-4 py-2 text-gray-700 transition-all duration-200 not-dark:bg-gray-50 hover:filter-none not-dark:hover:bg-gray-100 md:py-3 dark:border-border dark:bg-brand-dark dark:text-foreground dark:hover:bg-[var(--brand-dark-highlight)] dark:hover:bg-none"
                >
                    <div class="flex items-center gap-3">
                        <EyeOff
                            v-if="isPrivacyMode"
                            class="h-5 w-5 text-orange-500"
                        />
                        <Eye v-else class="h-5 w-5 text-gray-500" />
                        <div class="text-left">
                            <p class="text-sm font-medium">Modo Privacidade</p>
                            <p
                                class="text-xs text-gray-500 dark:text-muted-foreground"
                            >
                                {{
                                    isPrivacyMode
                                        ? 'Valores ocultos'
                                        : 'Valores visíveis'
                                }}
                            </p>
                        </div>
                    </div>
                    <div
                        aria-hidden="true"
                        class="relative inline-block h-6 w-12 transition duration-200 ease-in-out"
                    >
                        <span
                            class="absolute top-0 right-0 bottom-0 left-0 cursor-pointer rounded-full bg-gray-300 transition-all duration-200"
                            :class="{ 'bg-orange-500': isPrivacyMode }"
                        >
                            <span
                                class="absolute bottom-0.5 left-0.5 h-5 w-5 rounded-full bg-white transition-transform duration-200"
                                :class="{ 'translate-x-6': isPrivacyMode }"
                            ></span>
                        </span>
                    </div>
                </button>
            </AppTooltip>
        </div>
        <template #footer>
            <AppTooltip
                content="Receba um link por e-mail para redefinir sua senha."
                touch-label="Sobre recuperar acesso"
            >
                <Link
                    href="/forgot-password"
                    @before="preparePasswordRecovery"
                    class="inline-block cursor-pointer text-sm text-gray-600 transition-colors hover:text-gray-800 hover:underline dark:text-muted-foreground dark:hover:text-foreground"
                >
                    Recuperar acesso
                </Link>
            </AppTooltip>
        </template>
    </AuthSplitLayout>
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

@media (prefers-reduced-motion: reduce) {
    .login-notice-enter-active,
    .login-notice-leave-active {
        transition-duration: 1ms;
    }
}
</style>

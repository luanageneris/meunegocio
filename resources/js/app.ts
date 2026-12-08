import 'vue-sonner/style.css';
import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { Toaster } from 'vue-sonner';
import { initializeTheme } from './composables/useAppearance';
import { useAuth } from './composables/useAuth';
import {
    startIdleSessionTimeout,
    stopIdleSessionTimeout,
} from './composables/useIdleSessionTimeout';
import { isPublicAuthPage } from './utils/authPages';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// Accent-insensitive comparison to avoid duplicated app-name suffixes in titles
const normalizeTitle = (value: string) =>
    value
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');

// Inicializar autenticação e interceptadores
const auth = useAuth();
let idleTimeoutStarted = false;
let authCheckInProgress = false;

const handleIdleLogout = async () => {
    const csrfToken =
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content') || '';

    try {
        const response = await fetch('/logout', {
            method: 'POST',
            credentials: 'include',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        if (
            !response.ok &&
            response.status !== 401 &&
            response.status !== 419
        ) {
            console.error(
                `Falha ao encerrar a sessão por inatividade (HTTP ${response.status}).`,
            );
        }
    } catch (error) {
        console.error('Falha ao encerrar a sessão por inatividade:', error);
    } finally {
        auth.logout();
        window.location.replace('/login');
    }
};

const handleRemoteLogout = () => {
    auth.logout();
    window.location.replace('/login');
};

const startSessionIdleTimeout = () => {
    if (idleTimeoutStarted) {
        return;
    }

    idleTimeoutStarted = true;
    startIdleSessionTimeout(handleIdleLogout, handleRemoteLogout);
};

const synchronizeSessionTimeout = () => {
    if (auth.isAuthenticated.value) {
        startSessionIdleTimeout();
        return;
    }

    if (isPublicPage() || authCheckInProgress) {
        if (isPublicPage()) {
            stopIdleSessionTimeout();
            idleTimeoutStarted = false;
        }
        return;
    }

    authCheckInProgress = true;
    void auth
        .fetchCurrentUser()
        .then((user) => {
            if (user) {
                startSessionIdleTimeout();
            }
        })
        .finally(() => {
            authCheckInProgress = false;
        });
};

// ⭐ CRÍTICO: Detectar se estamos em página pública antes de carregar usuário
const isPublicPage = () => {
    if (typeof window === 'undefined') return false;
    return isPublicAuthPage();
};

// Função para renderizar a aplicação
const renderApp = () => {
    createInertiaApp({
        title: (title) => {
            if (!title) return appName;
            // Avoid duplicated suffix when the page title already contains the app name
            return normalizeTitle(title).includes(normalizeTitle(appName))
                ? title
                : `${title} - ${appName}`;
        },
        resolve: (name) =>
            resolvePageComponent(
                `./pages/${name}.vue`,
                import.meta.glob<DefineComponent>('./pages/**/*.vue'),
            ),
        setup({ el, App, props, plugin }) {
            const app = createApp({
                render: () =>
                    h('div', [
                        h(Toaster, {
                            position: 'top-right',
                            expand: true,
                            richColors: true,
                            closeButton: true,
                            containerAriaLabel: 'Notificações',
                            toastOptions: {
                                closeButtonAriaLabel: 'Fechar notificação',
                            },
                        }),
                        h(App, props),
                    ]),
            });

            app.use(plugin).component('Toaster', Toaster).mount(el);
        },
        progress: {
            color: '#4B5563',
        },
    });
};

router.on('navigate', (event) => {
    const token = event.detail.page.props.csrf_token;
    if (typeof token === 'string' && token) {
        document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', token);
    }

    synchronizeSessionTimeout();
});

// Se está em página pública, renderiza sem tentar carregar usuário
if (isPublicPage()) {
    renderApp();
} else {
    // Se está em página protegida, tenta carregar usuário da sessão
    auth.fetchCurrentUser()
        .then((user) => {
            if (user) {
                startSessionIdleTimeout();
            }
            renderApp();
        })
        .catch((error) => {
            console.error('Falha ao carregar autenticação:', error);
            // Aplicação ainda renderiza mesmo com erro de autenticação
            renderApp();
        });
}

// This will set light / dark mode on page load...
initializeTheme();

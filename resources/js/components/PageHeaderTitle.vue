<script setup lang="ts">
import AppTooltip from '@/components/AppTooltip.vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useAuth } from '@/composables/useAuth';
import { useAppearance } from '@/composables/useAppearance';
import { usePrivacy } from '@/composables/usePrivacy';
import { CircleHelp, Eye, EyeOff, Moon, Sun } from 'lucide-vue-next';

interface Props {
    title: string;
    subtitle?: string;
}

defineProps<Props>();

const auth = useAuth();
const showLogoutModal = ref(false);
const { appearance, updateAppearance } = useAppearance();
const { isPrivacyMode, togglePrivacy } = usePrivacy();

function toggleTheme() {
    updateAppearance(appearance.value === 'dark' ? 'light' : 'dark');
}

const handleLogout = async () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    try {
        // Prioritize Fortify web logout to fully terminate session/cookies.
        await fetch('/logout', {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        // Best-effort API token cleanup for Sanctum tokens.
        await fetch('/api/auth/logout', {
            method: 'POST',
            credentials: 'include',
            headers: {
                'Accept': 'application/json',
                'Authorization': `Bearer ${auth.token.value}`,
                'X-CSRF-TOKEN': csrfToken,
            },
        }).catch(() => null);
    } catch (error) {
        console.error('Erro ao fazer logout:', error);
    } finally {
        auth.logout();
        window.location.href = '/login';
    }
};

const openLogoutModal = () => {
    showLogoutModal.value = true;
};

const closeLogoutModal = () => {
    showLogoutModal.value = false;
};

const confirmLogout = async () => {
    showLogoutModal.value = false;
    await handleLogout();
};

const handleKeydown = (event: KeyboardEvent) => {
    if (!showLogoutModal.value) {
        return;
    }

    if (event.key === 'Escape') {
        closeLogoutModal();
        return;
    }

    if (event.key === 'Enter' || event.key === 'NumpadEnter') {
        event.preventDefault();
        void confirmLogout();
    }
};

onMounted(() => {
    if (typeof window !== 'undefined') {
        window.addEventListener('keydown', handleKeydown);
    }
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handleKeydown);
    }
});
</script>

<template>
    <div class="bg-gradient-to-r from-orange-400 to-amber-500 shadow-lg select-none" @copy.prevent>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-5">
            <div class="lg:ml-0 flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-1">
                    <h1 class="text-lg sm:text-2xl font-bold text-white">{{ title }}</h1>
                    <AppTooltip v-if="subtitle" :content="subtitle" side="bottom" align="start" clickable>
                        <button
                            type="button"
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-white hover:bg-white/20 transition-colors cursor-pointer"
                            :aria-label="`Sobre ${title}`"
                        >
                            <CircleHelp class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </AppTooltip>
                </div>

                <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                    <AppTooltip :content="appearance === 'dark' ? 'Ativar modo claro' : 'Ativar modo escuro'" side="bottom">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center h-9 w-9 rounded-lg bg-white/20 text-white hover:bg-white/30 transition-colors cursor-pointer"
                            :aria-label="appearance === 'dark' ? 'Ativar modo claro' : 'Ativar modo escuro'"
                            @click="toggleTheme"
                        >
                            <Sun v-if="appearance === 'dark'" class="h-4 w-4" />
                            <Moon v-else class="h-4 w-4" />
                        </button>
                    </AppTooltip>

                    <AppTooltip :content="isPrivacyMode ? 'Mostrar dados sensíveis' : 'Ocultar dados sensíveis'" side="bottom">
                        <button
                            type="button"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white/20 text-white hover:bg-white/30 transition-colors cursor-pointer"
                            :aria-label="isPrivacyMode ? 'Mostrar dados sensíveis' : 'Ocultar dados sensíveis'"
                            :aria-pressed="isPrivacyMode"
                            @click="togglePrivacy"
                        >
                            <EyeOff v-if="isPrivacyMode" class="h-4 w-4" aria-hidden="true" />
                            <Eye v-else class="h-4 w-4" aria-hidden="true" />
                        </button>
                    </AppTooltip>

                    <AppTooltip content="Sair da conta" side="bottom">
                        <button
                            type="button"
                            class="inline-flex h-9 w-9 items-center justify-center gap-2 rounded-lg bg-white/20 text-xs sm:text-sm font-semibold text-white hover:bg-white/30 transition-colors cursor-pointer sm:w-auto sm:px-3"
                            aria-label="Sair"
                            @click="openLogoutModal"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span class="hidden sm:inline">Sair</span>
                        </button>
                    </AppTooltip>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <div v-if="showLogoutModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm">
                <div class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-sm mx-4">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Sair da conta</h2>
                    <p class="text-gray-600 text-sm mb-6">Tem certeza que deseja sair?</p>
                    <div class="flex gap-3 justify-end">
                        <button
                            type="button"
                            @click="closeLogoutModal"
                            class="px-4 py-2 text-sm text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50 transition cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            @click="confirmLogout"
                            class="px-4 py-2 text-sm text-white bg-red-500 hover:bg-red-600 rounded-lg transition cursor-pointer"
                        >
                            Sair
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

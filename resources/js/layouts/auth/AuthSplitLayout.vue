<script setup lang="ts">
import AppLogoFull from '@/components/AppLogoFull.vue';
import AppTooltip from '@/components/AppTooltip.vue';
import Footer from '@/components/Footer.vue';
import { useAppearance } from '@/composables/useAppearance';
import { Link } from '@inertiajs/vue3';
import { usePreferredDark } from '@vueuse/core';
import { Moon, Sun } from 'lucide-vue-next';
import { computed } from 'vue';

defineProps<{ titleId: string }>();
const emit = defineEmits<{ navigateToLogin: [] }>();
const { appearance, updateAppearance } = useAppearance();
const prefersDark = usePreferredDark();
const isDarkMode = computed(
    () =>
        appearance.value === 'dark' ||
        (appearance.value === 'system' && prefersDark.value),
);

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
    updateAppearance(isDarkMode.value ? 'light' : 'dark');
}
</script>

<template>
    <div class="relative flex min-h-dvh flex-col bg-background">
        <AppTooltip
            content="Alternar entre tema claro e escuro."
            side="bottom"
            align="end"
            touch-label="Sobre o tema claro e escuro"
            touch-class="fixed top-3 right-14 z-50"
        >
            <button
                type="button"
                @click="toggleTheme"
                :aria-label="
                    isDarkMode ? 'Ativar modo claro' : 'Ativar modo escuro'
                "
                class="fixed top-4 right-4 z-50 inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border border-gray-200 bg-white/80 text-gray-600 shadow-sm backdrop-blur transition-colors hover:text-orange-500 dark:border-border dark:bg-card/80 dark:text-muted-foreground dark:hover:text-orange-400"
            >
                <Sun v-if="isDarkMode" class="h-4 w-4" />
                <Moon v-else class="h-4 w-4" />
            </button>
        </AppTooltip>

        <div class="flex flex-1">
            <aside
                class="relative hidden w-1/2 flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-slate-50 via-white to-orange-50 p-12 lg:flex dark:bg-brand-dark"
            >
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
                <Link
                    href="/login"
                    @before="emit('navigateToLogin')"
                    aria-label="Meu Negócio - voltar para o login"
                    class="relative z-10 block w-full max-w-md"
                >
                    <AppLogoFull loading="lazy" />
                </Link>
                <Footer compact in-branding />
            </aside>

            <main
                class="relative flex w-full items-center justify-center bg-gradient-to-br from-amber-50 to-orange-50 px-3 pt-12 pb-20 lg:w-1/2 lg:p-8 dark:bg-background dark:bg-none"
            >
                <div
                    class="pointer-events-none absolute inset-0 overflow-hidden lg:hidden"
                    aria-hidden="true"
                >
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
                    ></span>
                </div>
                <div class="relative z-10 w-full max-w-md">
                    <Link
                        href="/login"
                        @before="emit('navigateToLogin')"
                        aria-label="Meu Negócio - voltar para o login"
                        class="mx-auto mb-4 block w-48 max-w-full sm:w-56 lg:hidden"
                    >
                        <AppLogoFull />
                    </Link>
                    <section
                        :aria-labelledby="titleId"
                        class="rounded-2xl border border-border/50 bg-white p-3 shadow-xs sm:p-4 md:p-12 dark:bg-card dark:shadow-none"
                    >
                        <slot />
                    </section>
                    <div v-if="$slots.footer" class="mt-4 text-center">
                        <slot name="footer" />
                    </div>
                </div>
            </main>
        </div>

        <div class="lg:hidden">
            <Footer compact />
        </div>
    </div>
</template>

<style scoped>
:deep(:focus-visible) {
    outline: 3px solid color-mix(in srgb, var(--foreground) 70%, var(--primary));
    outline-offset: 2px;
}

.soap-bubble {
    position: absolute;
    bottom: -96px;
    z-index: 1;
    border: 1px solid rgba(255, 255, 255, 0.42);
    border-radius: 9999px;
    background:
        radial-gradient(
            circle at 32% 28%,
            rgba(255, 255, 255, 0.78) 0 5%,
            rgba(255, 255, 255, 0.12) 18%,
            transparent 46%
        ),
        radial-gradient(
            circle at 68% 70%,
            rgba(255, 255, 255, 0.08),
            transparent 58%
        );
    box-shadow:
        inset -5px -7px 12px rgba(255, 255, 255, 0.12),
        0 8px 18px rgba(255, 255, 255, 0.08);
    opacity: 0;
    animation: bubble-rise 12s ease-in-out infinite;
}

:global(html:not(.dark) .soap-bubble) {
    border-color: rgba(234, 88, 12, 0.36);
    background:
        radial-gradient(
            circle at 32% 28%,
            rgba(251, 146, 60, 0.48) 0 5%,
            rgba(251, 146, 60, 0.15) 18%,
            transparent 46%
        ),
        radial-gradient(
            circle at 68% 70%,
            rgba(234, 88, 12, 0.12),
            transparent 58%
        );
    box-shadow:
        inset -5px -7px 12px rgba(234, 88, 12, 0.12),
        0 8px 18px rgba(234, 88, 12, 0.08);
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
    .soap-bubble {
        animation: none;
        opacity: 0.18;
        bottom: 12%;
    }
}
</style>

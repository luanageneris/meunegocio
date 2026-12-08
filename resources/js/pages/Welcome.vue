<script setup lang="ts">
import AppLogoFull from '@/components/AppLogoFull.vue';
import AppTooltip from '@/components/AppTooltip.vue';
import Footer from '@/components/Footer.vue';
import { useAppearance } from '@/composables/useAppearance';
import { Head, Link } from '@inertiajs/vue3';
import { usePreferredDark } from '@vueuse/core';
import {
    BarChart3,
    Check,
    Lightbulb,
    ListChecks,
    Moon,
    Sparkles,
    Sun,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    canRegister: boolean;
}>();

const { appearance, updateAppearance } = useAppearance();
const prefersDark = usePreferredDark();
const isDarkMode = computed(
    () =>
        appearance.value === 'dark' ||
        (appearance.value === 'system' && prefersDark.value),
);

function toggleTheme() {
    updateAppearance(isDarkMode.value ? 'light' : 'dark');
}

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

const featureCards = [
    {
        icon: ListChecks,
        label: 'Registros',
        text: 'Entradas, saídas, comissões e importação de Excel',
    },
    {
        icon: BarChart3,
        label: 'Painel',
        text: 'Lucro, entradas, saídas e investimentos em gráficos',
    },
    {
        icon: Lightbulb,
        label: 'Oportunidades',
        text: 'Análises de entradas, dias da semana e fluxo de caixa',
    },
];

const benefits = [
    {
        title: 'Controle total das finanças',
        text: 'Registre entradas, saídas e comissões por dia, com tipos personalizados e observações.',
    },
    {
        title: 'Comissões por colaborador',
        text: 'Cadastre colaboradores e tipos de serviço com percentual de comissão e acompanhe o que cada um recebe.',
    },
    {
        title: 'Painel com gráficos',
        text: 'Compare entradas e saídas, lucros e investimentos por dia, semana, mês ou ano.',
    },
    {
        title: 'Oportunidades para crescer',
        text: 'Descubra os melhores dias da semana e acompanhe o fluxo de caixa com análises simples.',
    },
    {
        title: 'Importação de Excel',
        text: 'Importe entradas e saídas de planilhas com várias abas e acompanhe o resultado da importação.',
    },
    {
        title: 'Histórico e segurança',
        text: 'Alterações auditadas e dados isolados por empresa.',
    },
];
</script>

<template>
    <div
        class="relative min-h-screen overflow-x-clip bg-gradient-to-br from-white via-orange-50 to-orange-100 text-gray-900 dark:bg-brand-dark dark:text-slate-100"
    >
        <Head title="Meu Negócio - Gestão Financeira e Comissões" />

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

        <div
            class="pointer-events-none absolute inset-0 overflow-hidden"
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

        <header
            class="sticky top-0 z-30 bg-white/90 dark:bg-(--brand-dark-background)/90"
        >
            <div
                class="pointer-events-none absolute inset-x-0 top-full h-8 bg-gradient-to-b from-white/90 to-transparent dark:from-(--brand-dark-background)/90"
                aria-hidden="true"
            ></div>
            <div
                class="mx-auto flex max-w-6xl items-center justify-center px-3 py-3 lg:px-8"
            >
                <Link
                    href="/login"
                    aria-label="Meu Negócio - acessar a plataforma"
                    class="reveal mx-auto block w-44 max-w-full sm:w-52"
                >
                    <AppLogoFull />
                </Link>
            </div>
        </header>

        <main
            class="relative z-10 mx-auto w-full max-w-6xl min-w-0 overflow-x-clip px-3 pb-4 lg:px-8"
        >
            <section class="grid items-center gap-6 lg:grid-cols-2">
                <div class="space-y-3">
                    <h1
                        class="reveal pt-6 text-center text-2xl leading-tight font-bold text-primary sm:text-3xl"
                        style="animation-delay: 80ms"
                    >
                        Finanças e Comissões do seu Negócio
                    </h1>
                    <p
                        class="reveal text-center text-xs leading-relaxed text-gray-600 dark:text-slate-400"
                        style="animation-delay: 160ms"
                    >
                        Registre entradas e saídas, calcule comissões por
                        colaborador, acompanhe o lucro no painel, descubra
                        oportunidades e importe seus dados do Excel. Tudo em um
                        só lugar, com seus dados isolados e seguros por
                        empresa.
                    </p>
                    <div
                        class="reveal flex flex-wrap justify-center gap-3"
                        style="animation-delay: 240ms"
                    >
                        <Link
                            href="/login"
                            class="hidden cursor-pointer rounded-xl bg-orange-500 px-6 py-3 font-semibold text-white shadow-lg transition-all duration-200 hover:scale-105 hover:bg-orange-600 hover:shadow-xl active:scale-95 sm:inline-block dark:bg-orange-600 dark:hover:bg-orange-500"
                        >
                            Começar agora
                        </Link>
                        <Link
                            v-if="props.canRegister"
                            href="/registre-se"
                            class="cursor-pointer rounded-xl border border-orange-200/60 bg-white px-6 py-3 font-semibold text-orange-700 transition-all duration-200 hover:scale-105 hover:border-orange-400 hover:shadow-md active:scale-95 dark:border-slate-700/50 dark:bg-slate-900 dark:text-orange-300 dark:hover:border-orange-500"
                        >
                            Criar minha conta
                        </Link>
                    </div>
                    <div class="grid gap-3 pt-1 sm:grid-cols-3">
                        <div
                            v-for="(card, index) in featureCards"
                            :key="card.label"
                            class="reveal rounded-xl border border-orange-100/60 bg-white p-3 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:shadow-md sm:p-4 dark:border-slate-700/50 dark:bg-slate-900/80"
                            :style="{ animationDelay: `${320 + index * 90}ms` }"
                        >
                            <p
                                class="flex items-center gap-2 text-sm font-semibold text-orange-600 dark:text-orange-400"
                            >
                                <component
                                    :is="card.icon"
                                    class="icon-float h-4 w-4"
                                    aria-hidden="true"
                                />
                                {{ card.label }}
                            </p>
                            <p
                                class="text-xs text-gray-600 dark:text-slate-400"
                            >
                                {{ card.text }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="reveal relative" style="animation-delay: 280ms">
                    <div
                        class="absolute -inset-6 rounded-3xl bg-gradient-to-br from-orange-200/60 via-white to-white blur-3xl dark:from-orange-600/20 dark:via-slate-800 dark:to-slate-900"
                    ></div>
                    <div
                        class="relative"
                    >
                        <div
                            class="border-b border-orange-100/60 pt-6 pb-1 dark:border-slate-700/50"
                        >
                            <p
                                class="flex items-center gap-2 text-lg font-semibold text-primary"
                            >
                                <Sparkles
                                    class="icon-float h-5 w-5 text-primary"
                                    aria-hidden="true"
                                />
                                O que você consegue
                            </p>
                        </div>
                        <ul
                            class="space-y-2 pt-3 text-gray-800 dark:text-slate-200"
                        >
                            <li
                                v-for="(benefit, index) in benefits"
                                :key="benefit.title"
                                class="reveal flex items-start gap-3"
                                :style="{
                                    animationDelay: `${420 + index * 100}ms`,
                                }"
                            >
                                <Check
                                    class="icon-pulse mt-0.5 h-4 w-4 shrink-0 text-orange-500 dark:text-orange-400"
                                    :style="{
                                        animationDelay: `${index * 400}ms`,
                                    }"
                                    aria-hidden="true"
                                />
                                <div>
                                    <p
                                        class="text-sm font-semibold dark:text-slate-100"
                                    >
                                        {{ benefit.title }}
                                    </p>
                                    <p
                                        class="text-xs text-gray-600 dark:text-slate-400"
                                    >
                                        {{ benefit.text }}
                                    </p>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>
        </main>

        <div
            class="fixed inset-x-0 bottom-0 z-40 bg-transparent p-3 pb-[calc(env(safe-area-inset-bottom)+0.75rem)] sm:hidden"
        >
            <Link
                href="/login"
                class="block w-full cursor-pointer rounded-xl bg-orange-500 px-6 py-3 text-center font-semibold text-white shadow-lg transition-all duration-200 hover:bg-orange-600 hover:shadow-xl active:scale-95 dark:bg-orange-600 dark:hover:bg-orange-500"
            >
                Começar agora
            </Link>
        </div>
    </div>
    <div class="pb-[calc(env(safe-area-inset-bottom)+4.75rem)] sm:pb-0">
        <Footer />
    </div>
</template>

<style scoped>
.reveal {
    animation: fade-up 0.7s ease-out both;
}

@keyframes fade-up {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.icon-float {
    animation: icon-float 3.2s ease-in-out infinite;
}

.icon-pulse {
    animation: icon-pulse 2.8s ease-in-out infinite;
}

@keyframes icon-float {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-2px);
    }
}

@keyframes icon-pulse {
    0%,
    100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.18);
    }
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
    .reveal,
    .icon-float,
    .icon-pulse {
        animation: none;
    }

    .soap-bubble {
        animation: none;
        opacity: 0.18;
        bottom: 12%;
    }
}
</style>

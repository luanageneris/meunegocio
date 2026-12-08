<script setup lang="ts">
defineProps<{
    compact?: boolean
    inBranding?: boolean
}>()

const currentYear = new Date().getFullYear();
</script>

<template>
    <footer
        :class="[
            compact
                ? (inBranding
                    ? 'hidden lg:block lg:absolute lg:bottom-0 lg:left-0 lg:right-auto lg:w-full z-40'
                    : 'fixed bottom-0 left-0 right-0 z-40')
                : 'mt-auto',
            inBranding
                ? 'lg:bg-transparent dark:lg:bg-transparent'
                : 'bg-gradient-to-br from-amber-50 to-orange-100 dark:!bg-background dark:bg-none',
        ]"
    >
        <div :class="compact ? 'px-3 py-2' : 'px-4 py-2 sm:px-6 sm:py-6 lg:px-8'" class="max-w-7xl mx-auto">
            <template v-if="compact">
                <p :class="inBranding ? 'text-gray-600 dark:text-white/80' : 'text-gray-600 dark:text-slate-300'" class="text-[10px] text-center">
                    © {{ currentYear }} MEU NEGÓCIO · Desenvolvido por
                    <a
                        href="https://pt.linkedin.com/in/luana-carvalho-mesquita"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-medium hover:text-orange-600 dark:hover:text-orange-400 transition-colors"
                    >
                        Luana Mesquita
                    </a>.
                    <span aria-hidden="true"> · </span>
                    <a
                        href="/politica-de-privacidade"
                        class="inline-block font-medium hover:text-orange-600 hover:underline dark:hover:text-orange-400 transition-colors"
                    >
                        Política de Privacidade
                    </a>
                </p>
            </template>
            <div v-else class="flex flex-col sm:flex-row items-center justify-between gap-1 sm:gap-4">
                <div class="hidden sm:flex items-center gap-2 text-xs text-gray-600 dark:text-slate-300">
                    <svg class="w-5 h-5 text-orange-500 dark:text-orange-400" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 3.5a1.5 1.5 0 013 0V4a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-.5a1.5 1.5 0 000 3h.5a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-.5a1.5 1.5 0 00-3 0v.5a1 1 0 01-1 1H6a1 1 0 01-1-1v-3a1 1 0 00-1-1h-.5a1.5 1.5 0 010-3H4a1 1 0 001-1V6a1 1 0 011-1h3a1 1 0 001-1v-.5z"/>
                    </svg>
                    <span class="font-medium">MEU NEGÓCIO</span>
                </div>
                
                <div class="text-[11px] sm:text-xs text-gray-600 text-center dark:text-slate-300">
                    <p>© {{ currentYear }} MEU NEGÓCIO<span class="hidden sm:inline">. Todos os direitos reservados.</span></p>
                    <p class="mt-0.5 sm:mt-1">
                        Desenvolvido por
                        <a
                            href="https://pt.linkedin.com/in/luana-carvalho-mesquita"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-medium hover:text-orange-600 dark:hover:text-orange-400 transition-colors"
                        >
                            Luana Mesquita
                        </a>.
                    </p>
                </div>
                
                <div class="flex items-center gap-3 sm:gap-4 text-[11px] sm:text-xs text-gray-500 dark:text-slate-400">
                    <a href="/termos" class="hover:text-orange-600 dark:hover:text-orange-400 transition">Termos</a>
                    <span class="text-gray-300 dark:text-slate-600">•</span>
                    <a href="/politica-de-privacidade" class="hover:text-orange-600 dark:hover:text-orange-400 transition">Política de Privacidade</a>
                </div>
            </div>
        </div>
    </footer>
</template>

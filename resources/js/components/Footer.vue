<script setup lang="ts">
defineProps<{
    compact?: boolean
}>()

const currentYear = new Date().getFullYear();
</script>

<template>
    <footer
        :class="compact
            ? 'fixed bottom-0 left-0 right-0 z-40 lg:relative lg:bottom-auto'
            : 'mt-auto'"
        class="bg-gradient-to-br from-amber-50 to-orange-100 dark:!bg-background dark:bg-none"
    >
        <div :class="compact ? 'px-3 py-2 lg:px-8 lg:py-6' : 'px-4 py-3 sm:px-6 sm:py-6 lg:px-8'" class="max-w-7xl mx-auto">
            <template v-if="compact">
                <p class="text-[10px] text-gray-600 dark:text-slate-300 text-center">
                    © {{ currentYear }} MEU NEGÓCIO · Desenvolvido por Luana Mesquita.
                </p>
            </template>
            <div v-else class="flex flex-col sm:flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2 text-xs text-gray-600 dark:text-slate-300">
                    <svg class="w-5 h-5 text-orange-500 dark:text-orange-400" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 3.5a1.5 1.5 0 013 0V4a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-.5a1.5 1.5 0 000 3h.5a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-.5a1.5 1.5 0 00-3 0v.5a1 1 0 01-1 1H6a1 1 0 01-1-1v-3a1 1 0 00-1-1h-.5a1.5 1.5 0 010-3H4a1 1 0 001-1V6a1 1 0 011-1h3a1 1 0 001-1v-.5z"/>
                    </svg>
                    <span class="font-medium">MEU NEGÓCIO</span>
                </div>
                
                <div class="text-xs text-gray-600 text-center dark:text-slate-300">
                    <p>© {{ currentYear }} MEU NEGÓCIO. Todos os direitos reservados.</p>
                    <p class="mt-1">Desenvolvido por Luana Mesquita.</p>
                </div>
                
                <div class="flex items-center gap-4 text-xs text-gray-500 dark:text-slate-400">
                    <a href="/termos" class="hover:text-orange-600 dark:hover:text-orange-400 transition">Termos</a>
                    <span class="text-gray-300 dark:text-slate-600">•</span>
                    <a href="/politica-de-privacidade" class="hover:text-orange-600 dark:hover:text-orange-400 transition">Política de Privacidade</a>
                </div>
            </div>
        </div>
    </footer>
</template>
